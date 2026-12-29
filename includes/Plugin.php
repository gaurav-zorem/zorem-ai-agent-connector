<?php
/**
 * Plugin bootstrap.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Abilities\CoreAbilities;
use AiAgentOs\Admin\AdminMenu;
use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentLifecycle;
use AiAgentOs\Agents\AgentRepository;
use AiAgentOs\Agents\ShadowUserManager;
use AiAgentOs\Agents\TokenService;
use AiAgentOs\Audit\ActivityPresenter;
use AiAgentOs\Audit\ActivityRecorder;
use AiAgentOs\Audit\ActivityRepository;
use AiAgentOs\Audit\CallAnnotations;
use AiAgentOs\Auth\AgentAuthenticator;
use AiAgentOs\Auth\BearerTokenResolver;
use AiAgentOs\Brain\AgentReaders;
use AiAgentOs\Bridge\BridgeRegistration;
use AiAgentOs\Bridge\CoreAgentContext;
use AiAgentOs\Bridge\CoreAgentDirectory;
use AiAgentOs\Bridge\CorePermissionAuthority;
use AiAgentOs\Core\Container;
use AiAgentOs\Core\Cron;
use AiAgentOs\Core\Installer;
use AiAgentOs\Core\Requirements;
use AiAgentOs\Core\Settings;
use AiAgentOs\Governance\AbilityGate;
use AiAgentOs\Governance\GovernedAbilities;
use AiAgentOs\Governance\GrantAuthority;
use AiAgentOs\Governance\AbilityInventory;
use AiAgentOs\Governance\CapabilityBridge;
use AiAgentOs\Governance\CapMaps\CapMapLoader;
use AiAgentOs\Governance\PermissionRepository;
use AiAgentOs\Governance\PermissionResolver;
use AiAgentOs\Governance\RiskClassifier;
use AiAgentOs\Mcp\BrainResources;
use AiAgentOs\Mcp\McpBootstrap;
use AiAgentOs\Mcp\ServerBuilder;
use AiAgentOs\Mcp\TransportPermission;
use AiAgentOs\Privacy\CoveredAbilities;
use AiAgentOs\Privacy\CustomerDataExposure;
use AiAgentOs\Privacy\PiiRedactor;
use AiAgentOs\Rest\ActivityController;
use AiAgentOs\Rest\AgentsController;
use AiAgentOs\Rest\SettingsController;
use AiAgentOs\Rest\SkillsController;
use AiAgentOs\Skills\SkillRepository;
use AiAgentOs\Skills\SkillResolver;
use AiAgentOs\Compat\LegacyApi;

/**
 * Wires services into WordPress.
 *
 * `boot()` only registers hooks: nothing does work at construction time and no
 * service touches the database until asked. `register_services()` is the map
 * of the whole system — every service the plugin has is registered there.
 */
final class Plugin {

	/**
	 * The instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Service container.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Constructor.
	 *
	 * @param Requirements $requirements The checked requirements.
	 */
	private function __construct( Requirements $requirements ) {
		$this->container = new Container();
		$this->container->instance( Requirements::class, $requirements );
		$this->register_services();
	}

	/**
	 * The instance, created on first call.
	 *
	 * @param Requirements|null $requirements The checked requirements; used only on first call.
	 */
	public static function instance( ?Requirements $requirements = null ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $requirements ?? new Requirements() );
		}

		return self::$instance;
	}

	/**
	 * The service container.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Register hooks. Safe to call more than once.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'admin_init', array( Installer::class, 'maybe_upgrade' ) );
		add_action( 'rest_api_init', array( Installer::class, 'maybe_upgrade_schema' ), 0 );
		add_action( 'init', array( Installer::class, 'maybe_upgrade_on_cron' ), 0 );
		add_action( 'admin_init', array( $this, 'ensure_brain_host' ) );

		/*
		 * Start the shared Website Brain: its abilities, and its pipeline
		 * (extraction tick, content sources, curated registry). Runs once even
		 * when another Agent OS plugin boots too; only a booting host starts it,
		 * so a site that stood this plugin down for the legacy plugin runs none of it.
		 */
		\ZoremAgentBrain\V1\Brain::start();

		/*
		 * Governance. The gate wraps every ability as it registers, so it is
		 * hooked first; the transport, the journal and MCP follow. With no
		 * agent acting, every one of them is transparent.
		 */
		$this->container->get( AbilityGate::class )->register();
		$this->container->get( AgentReaders::class )->register();
		$this->container->get( BrainResources::class )->register();
		// Each skill's full text as a resource; its excerpt goes into the server's instructions.
		$this->container->get( Mcp\SkillResources::class )->register();
		( new \AiAgentOs\Abilities\WhoAmI() )->register();
		$this->container->get( CoreAbilities::class )->register();
		$this->container->get( \AiAgentOs\Agents\SiteAgent::class )->register();
		$this->container->get( ShadowUserManager::class )->register();
		$this->container->get( AgentAuthenticator::class )->register();
		$this->container->get( Mcp\NotFoundResponse::class )->register();
		// The adapter's answers in the array form the filters on them read; runs before all of them.
		$this->container->get( Mcp\AnswerShape::class )->register();
		// Whether this server passes the Authorization header on: Diagnostics, Site Health, the Connection section.
		$this->container->get( Mcp\AuthorizationHeaderCheck::class )->register();
		// A session the site has forgotten answers 404, so the client starts a new one (MCP specification).
		$this->container->get( Mcp\SessionNotFound::class )->register();
		// JSON-RPC batches are refused, by the adapter's own rule for what is a batch.
		$this->container->get( Mcp\BatchRefusal::class )->register();
		// Tool schemas in tools/list sent as valid JSON Schema ({} rather than []), which ChatGPT requires.
		$this->container->get( Mcp\ToolSchemaNormalizer::class )->register();
		// A session whose tools changed is told so (listChanged), with its next reply.
		$this->container->get( Mcp\ToolListChanges::class )->register();
		// The connection's name, description and icon, as AI apps show them (serverInfo).
		$this->container->get( Mcp\ServerIdentity::class )->register();
		// The agent's MCP address, given to it when it is set up.
		$this->container->get( Mcp\AgentAddress::class )->register();
		$this->container->get( McpBootstrap::class )->register();

		// The connect flow: discovery, the OAuth endpoints, and the consent screen (admin).
		$this->container->get( OAuth\OAuthStore::class )->register();
		$this->container->get( OAuth\DiscoveryServer::class )->register();
		$this->container->get( OAuth\OAuthController::class )->register();
		$this->container->get( Cron::class )->register();

		// The Activity Log: calls that never reach a tool, and the daily clean-up.
		$this->container->get( Mcp\RequestJournal::class )->register();
		$this->container->get( ActivityRepository::class )->register();

		// Asks once for permission to share basic site details with Zorem; sends nothing without it.
		( new Tracking\UsageTracking( $this->container->get( Settings::class ), $this->container->get( AgentRepository::class ) ) )->register();

		// The legacy plugin's public functions, now that it is known not to be active.
		LegacyApi::load();

		/**
		 * Bridge registration.
		 *
		 * @var BridgeRegistration $bridge
		 */
		$bridge = $this->container->get( BridgeRegistration::class );
		$bridge->register();

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		if ( is_admin() ) {
			$this->container->get( OAuth\ConsentScreen::class )->register();

			/**
			 * Admin menu.
			 *
			 * @var AdminMenu $menu
			 */
			$menu = $this->container->get( AdminMenu::class );
			$menu->register();

			// The Website Brain screens: under this menu, or once under AI Agent OS's when both run (D-10).
			\ZoremAgentBrain\V1\Brain::screens()->mount( 'ai-agent-os', AdminMenu::MENU_SLUG, AI_AGENT_OS_PATH . 'assets/zui/', AI_AGENT_OS_URL . 'assets/zui/' );

			// Zorem Delivery Timeline (free on WordPress.org): a notice on every admin screen but this plugin's own.
			( new Admin\DeliveryTimelineNotice() )->register();

			// What is new in this version, and what PRO adds: once per version and user.
			( new Admin\WhatsNewNotice() )->register();

			// The quick start, opened once after activation.
			( new Admin\QuickStart() )->register();
		}

		/**
		 * Fires once this plugin has registered its hooks.
		 *
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'ai_agent_os_loaded', $this );
	}

	/**
	 * Register the administrator REST routes. Every one needs `manage_agent_os` and the REST nonce.
	 */
	public function register_routes(): void {
		$controllers = array( ActivityController::class, AgentsController::class, SettingsController::class, SkillsController::class );

		foreach ( $controllers as $controller ) {
			$this->container->get( $controller )->register_routes();
		}
	}

	/**
	 * Keep this plugin recorded as a host of the shared Website Brain.
	 *
	 * Activation records it; this also covers activation paths that skip the
	 * hook and refreshes the recorded version after an update.
	 */
	public function ensure_brain_host(): void {
		\ZoremAgentBrain\V1\Brain::ensure_host( 'ai-agent-os', AI_AGENT_OS_VERSION, AI_AGENT_OS_BASENAME );
	}

	/**
	 * Every service the plugin provides.
	 */
	private function register_services(): void {
		$c = $this->container;

		$c->set( Settings::class, static fn (): Settings => new Settings() );

		$c->set( BridgeRegistration::class, static fn ( Container $c ): BridgeRegistration => new BridgeRegistration( $c ) );

		// Identity.
		$c->set( AgentRepository::class, static fn (): AgentRepository => new AgentRepository() );
		$c->set( TokenService::class, static fn (): TokenService => new TokenService() );
		$c->set( ShadowUserManager::class, static fn (): ShadowUserManager => new ShadowUserManager() );
		$c->set(
			AgentLifecycle::class,
			static fn ( Container $c ): AgentLifecycle => new AgentLifecycle(
				$c->get( AgentRepository::class ),
				$c->get( TokenService::class )
			)
		);
		$c->set( BearerTokenResolver::class, static fn ( Container $c ): BearerTokenResolver => new BearerTokenResolver( $c->get( AgentRepository::class ), $c->get( TokenService::class ) ) );
		$c->set( AgentAuthenticator::class, static fn ( Container $c ): AgentAuthenticator => new AgentAuthenticator( $c->get( BearerTokenResolver::class ), $c->get( AgentRepository::class ), $c->get( Auth\OAuthAccessTokenResolver::class ) ) );

		// The connect flow (OAuth for MCP clients).
		$c->set( OAuth\OAuthStore::class, static fn ( Container $c ): OAuth\OAuthStore => new OAuth\OAuthStore( $c->get( TokenService::class ) ) );
		$c->set( OAuth\CimdFetcher::class, static fn (): OAuth\CimdFetcher => new OAuth\CimdFetcher() );
		$c->set( OAuth\OAuthMetadata::class, static fn ( Container $c ): OAuth\OAuthMetadata => new OAuth\OAuthMetadata( $c->get( Settings::class ) ) );
		$c->set( OAuth\ClientResolver::class, static fn ( Container $c ): OAuth\ClientResolver => new OAuth\ClientResolver( $c->get( OAuth\CimdFetcher::class ), $c->get( OAuth\OAuthStore::class ), $c->get( Settings::class ) ) );
		$c->set( OAuth\DiscoveryServer::class, static fn ( Container $c ): OAuth\DiscoveryServer => new OAuth\DiscoveryServer( $c->get( OAuth\OAuthMetadata::class ), $c->get( Settings::class ) ) );
		$c->set(
			OAuth\OAuthController::class,
			static fn ( Container $c ): OAuth\OAuthController => new OAuth\OAuthController(
				$c->get( OAuth\OAuthMetadata::class ),
				$c->get( OAuth\OAuthStore::class ),
				$c->get( OAuth\ClientResolver::class ),
				$c->get( AgentRepository::class ),
				$c->get( Settings::class ),
				$c->get( OAuth\SignInRefusals::class )
			)
		);
		$c->set( OAuth\SignInRefusals::class, static fn ( Container $c ): OAuth\SignInRefusals => new OAuth\SignInRefusals( $c->get( Mcp\LastRefusal::class ) ) );
		$c->set(
			OAuth\ConsentScreen::class,
			static fn ( Container $c ): OAuth\ConsentScreen => new OAuth\ConsentScreen(
				$c->get( OAuth\ClientResolver::class ),
				$c->get( OAuth\OAuthStore::class ),
				$c->get( AgentRepository::class ),
				$c->get( PermissionRepository::class ),
				$c->get( PermissionResolver::class ),
				$c->get( AbilityInventory::class ),
				$c->get( Settings::class ),
				$c->get( GrantAuthority::class )
			)
		);
		$c->set(
			Auth\OAuthAccessTokenResolver::class,
			static fn ( Container $c ): Auth\OAuthAccessTokenResolver => new Auth\OAuthAccessTokenResolver(
				$c->get( OAuth\OAuthStore::class ),
				$c->get( AgentRepository::class ),
				$c->get( BearerTokenResolver::class )
			)
		);

		// Permissions.
		$c->set( CoreAbilities::class, static fn (): CoreAbilities => new CoreAbilities() );
		$c->set( CapMapLoader::class, static fn ( Container $c ): CapMapLoader => new CapMapLoader( $c->get( CoreAbilities::class ) ) );
		$c->set( RiskClassifier::class, static fn (): RiskClassifier => new RiskClassifier() );
		$c->set( GovernedAbilities::class, static fn (): GovernedAbilities => new GovernedAbilities() );
		$c->set( Core\SafetyChecks::class, static fn ( Container $c ): Core\SafetyChecks => new Core\SafetyChecks( $c->get( GovernedAbilities::class ) ) );
		$c->set( GrantAuthority::class, static fn ( Container $c ): GrantAuthority => new GrantAuthority( $c->get( CapMapLoader::class ), $c->get( AbilityInventory::class ) ) );
		$c->set( \AiAgentOs\Governance\PermissionDrafts::class, static fn ( Container $c ): \AiAgentOs\Governance\PermissionDrafts => new \AiAgentOs\Governance\PermissionDrafts( $c->get( AgentRepository::class ), $c->get( PermissionRepository::class ), $c->get( AbilityInventory::class ), $c->get( GrantAuthority::class ) ) );
		$c->set( AbilityInventory::class, static fn ( Container $c ): AbilityInventory => new AbilityInventory( $c->get( RiskClassifier::class ), $c->get( CapMapLoader::class ), $c->get( GovernedAbilities::class ) ) );
		$c->set( CapabilityBridge::class, static fn ( Container $c ): CapabilityBridge => new CapabilityBridge( $c->get( CapMapLoader::class ) ) );
		$c->set( PermissionRepository::class, static fn (): PermissionRepository => new PermissionRepository() );
		$c->set( \AiAgentOs\Agents\SiteAgent::class, static fn ( Container $c ): \AiAgentOs\Agents\SiteAgent => new \AiAgentOs\Agents\SiteAgent( $c->get( AgentRepository::class ), $c->get( ShadowUserManager::class ), $c->get( AbilityInventory::class ), $c->get( PermissionRepository::class ) ) );
		$c->set(
			PermissionResolver::class,
			static fn ( Container $c ): PermissionResolver => new PermissionResolver( $c->get( PermissionRepository::class ), $c->get( RiskClassifier::class ), $c->get( AbilityInventory::class ), $c->get( Settings::class ), $c->get( AgentReaders::class ), $c->get( GovernedAbilities::class ), $c->get( SkillResolver::class ) )
		);

		// Skills: instructions the administrator writes and assigns to the agent. They never grant anything.
		$c->set( SkillRepository::class, static fn ( Container $c ): SkillRepository => new SkillRepository( $c->get( AgentRepository::class ) ) );
		$c->set(
			SkillResolver::class,
			static fn ( Container $c ): SkillResolver => new SkillResolver(
				$c->get( SkillRepository::class ),
				// Asked of the permission authority when a skill is checked, not at construction: the authority asks this resolver about skill resources.
				static fn ( Agent $agent, string $ability ): bool => $c->get( PermissionResolver::class )->resolve_by_name( $agent, $ability )->is_allowed()
			)
		);
		$c->set( Mcp\SkillResources::class, static fn ( Container $c ): Mcp\SkillResources => new Mcp\SkillResources( $c->get( SkillRepository::class ), $c->get( SkillResolver::class ) ) );
		$c->set(
			AbilityGate::class,
			static fn ( Container $c ): AbilityGate => new AbilityGate( $c->get( PermissionResolver::class ), $c->get( CapabilityBridge::class ), $c->get( ActivityRecorder::class ), $c->get( PiiRedactor::class ), $c->get( CallAnnotations::class ), $c->get( RiskClassifier::class ), $c->get( GovernedAbilities::class ) )
		);

		// The Website Brain: the agent as a reader, and its entries as MCP resources.
		$c->set( AgentReaders::class, static fn ( Container $c ): AgentReaders => new AgentReaders( $c->get( AgentRepository::class ), $c->get( PermissionRepository::class ) ) );
		$c->set( BrainResources::class, static fn ( Container $c ): BrainResources => new BrainResources( $c->get( AgentReaders::class ), $c->get( PermissionRepository::class ) ) );

		// Activity and privacy.
		$c->set( ActivityRecorder::class, static fn ( Container $c ): ActivityRecorder => new ActivityRecorder( $c->get( Settings::class ) ) );
		$c->set( ActivityRepository::class, static fn (): ActivityRepository => new ActivityRepository() );
		$c->set( ActivityPresenter::class, static fn ( Container $c ): ActivityPresenter => new ActivityPresenter( $c->get( AbilityInventory::class ), $c->get( AgentRepository::class ) ) );
		$c->set( Mcp\RequestJournal::class, static fn ( Container $c ): Mcp\RequestJournal => new Mcp\RequestJournal( $c->get( ActivityRecorder::class ), $c->get( PermissionResolver::class ), $c->get( AbilityInventory::class ), $c->get( RiskClassifier::class ) ) );
		$c->set( CallAnnotations::class, static fn (): CallAnnotations => new CallAnnotations() );
		$c->set( Cron::class, static fn ( Container $c ): Cron => new Cron( $c->get( Settings::class ) ) );
		$c->set( CoveredAbilities::class, static fn (): CoveredAbilities => new CoveredAbilities() );
		$c->set( PiiRedactor::class, static fn ( Container $c ): PiiRedactor => new PiiRedactor( $c->get( CoveredAbilities::class ) ) );
		$c->set( CustomerDataExposure::class, static fn ( Container $c ): CustomerDataExposure => new CustomerDataExposure( $c->get( CoveredAbilities::class ), $c->get( PermissionRepository::class ) ) );

		// MCP.
		$c->set( Mcp\LastRefusal::class, static fn (): Mcp\LastRefusal => new Mcp\LastRefusal() );
		$c->set( TransportPermission::class, static fn ( Container $c ): TransportPermission => new TransportPermission( $c->get( ActivityRecorder::class ), $c->get( Mcp\LastRefusal::class ) ) );
		$c->set( Mcp\AgentAddress::class, static fn ( Container $c ): Mcp\AgentAddress => new Mcp\AgentAddress( $c->get( AgentRepository::class ) ) );
		$c->set( Mcp\AuthorizationHeaderCheck::class, static fn ( Container $c ): Mcp\AuthorizationHeaderCheck => new Mcp\AuthorizationHeaderCheck( $c->get( BearerTokenResolver::class ) ) );
		$c->set( Mcp\SessionNotFound::class, static fn (): Mcp\SessionNotFound => new Mcp\SessionNotFound() );
		$c->set( Mcp\ToolSchemaNormalizer::class, static fn (): Mcp\ToolSchemaNormalizer => new Mcp\ToolSchemaNormalizer() );
		$c->set( Mcp\ToolListChanges::class, static fn (): Mcp\ToolListChanges => new Mcp\ToolListChanges() );
		$c->set( Mcp\ServerIdentity::class, static fn (): Mcp\ServerIdentity => new Mcp\ServerIdentity() );
		$c->set( Mcp\BatchRefusal::class, static fn ( Container $c ): Mcp\BatchRefusal => new Mcp\BatchRefusal( $c->get( ActivityRecorder::class ) ) );
		$c->set( ServerBuilder::class, static fn ( Container $c ): ServerBuilder => new ServerBuilder( $c->get( PermissionResolver::class ), $c->get( TransportPermission::class ), $c->get( BrainResources::class ), $c->get( Mcp\AgentAddress::class ), $c->get( Mcp\SkillResources::class ), $c->get( SkillResolver::class ) ) );
		$c->set( McpBootstrap::class, static fn ( Container $c ): McpBootstrap => new McpBootstrap( $c->get( Requirements::class ), $c->get( Settings::class ), $c->get( ServerBuilder::class ) ) );

		// What Core provides to other plugins through the bridge.
		$c->set( CoreAgentContext::class, static fn ( Container $c ): CoreAgentContext => new CoreAgentContext( $c->get( AgentRepository::class ) ) );
		$c->set( CoreAgentDirectory::class, static fn ( Container $c ): CoreAgentDirectory => new CoreAgentDirectory( $c->get( AgentRepository::class ) ) );
		$c->set( CorePermissionAuthority::class, static fn ( Container $c ): CorePermissionAuthority => new CorePermissionAuthority( $c->get( AgentRepository::class ), $c->get( PermissionResolver::class ) ) );

		// The administrator's REST routes.
		$c->set( ActivityController::class, static fn ( Container $c ): ActivityController => new ActivityController( $c ) );
		$c->set( AgentsController::class, static fn ( Container $c ): AgentsController => new AgentsController( $c ) );
		$c->set( SettingsController::class, static fn ( Container $c ): SettingsController => new SettingsController( $c ) );
		$c->set( SkillsController::class, static fn ( Container $c ): SkillsController => new SkillsController( $c ) );

		$c->set( Mcp\AnswerShape::class, static fn (): Mcp\AnswerShape => new Mcp\AnswerShape() );
		$c->set( Mcp\NotFoundResponse::class, static fn (): Mcp\NotFoundResponse => new Mcp\NotFoundResponse() );
		$c->set(
			AdminMenu::class,
			static fn ( Container $c ): AdminMenu => new AdminMenu( $c->get( Requirements::class ) )
		);
	}
}
