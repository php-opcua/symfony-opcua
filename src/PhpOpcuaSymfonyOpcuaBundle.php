<?php

declare(strict_types=1);

namespace PhpOpcua\SymfonyOpcua;

use PhpOpcua\Client\OpcUaClientInterface;
use PhpOpcua\SymfonyOpcua\Command\SessionCommand;
use PhpOpcua\SymfonyOpcua\Logging\LoggerResolverFactory;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Symfony bundle for OPC UA client integration with optional session manager support.
 */
class PhpOpcuaSymfonyOpcuaBundle extends AbstractBundle
{
    /**
     * @param DefinitionConfigurator $definition
     * @return void
     */
    public function configure(DefinitionConfigurator $definition): void
    {
        /** @phpstan-ignore-next-line */
        $definition->rootNode()
            ->children()
                ->scalarNode('default')
                    ->defaultValue('default')
                ->end()
                ->arrayNode('session_manager')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                        ->end()
                        ->scalarNode('socket_path')
                            ->defaultValue('%kernel.project_dir%/var/opcua-session-manager.sock')
                        ->end()
                        ->integerNode('timeout')
                            ->defaultValue(600)
                        ->end()
                        ->integerNode('cleanup_interval')
                            ->defaultValue(30)
                        ->end()
                        ->scalarNode('auth_token')
                            ->defaultNull()
                        ->end()
                        ->integerNode('max_sessions')
                            ->defaultValue(100)
                        ->end()
                        ->integerNode('socket_mode')
                            ->beforeNormalization()
                                // YAML reads 0600 as a string: only 0o600 is an octal number.
                                ->ifTrue(static fn (mixed $value): bool => is_string($value) && preg_match('/^0[0-7]+$/', $value) === 1)
                                ->then(static fn (string $value): int => (int) octdec($value))
                            ->end()
                            ->defaultValue(0600)
                        ->end()
                        ->arrayNode('allowed_cert_dirs')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                        ->scalarNode('log_channel')
                            ->defaultNull()
                        ->end()
                        ->scalarNode('cache_pool')
                            ->defaultValue('cache.app')
                        ->end()
                        ->booleanNode('auto_publish')
                            ->defaultFalse()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('connections')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('endpoint')
                                ->isRequired()
                                ->cannotBeEmpty()
                            ->end()
                            ->scalarNode('security_policy')
                                ->defaultValue('None')
                            ->end()
                            ->scalarNode('security_mode')
                                ->defaultValue('None')
                            ->end()
                            ->scalarNode('username')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('password')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('client_certificate')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('client_key')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('ca_certificate')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('user_certificate')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('user_key')
                                ->defaultNull()
                            ->end()
                            ->floatNode('timeout')
                                ->defaultValue(5.0)
                            ->end()
                            ->integerNode('auto_retry')
                                ->defaultNull()
                            ->end()
                            ->integerNode('batch_size')
                                ->defaultNull()
                            ->end()
                            ->integerNode('browse_max_depth')
                                ->defaultValue(10)
                            ->end()
                            ->scalarNode('log_channel')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('trust_store_path')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('trust_policy')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('auto_accept')
                                ->defaultFalse()
                            ->end()
                            ->booleanNode('auto_accept_force')
                                ->defaultFalse()
                            ->end()
                            ->booleanNode('auto_detect_write_type')
                                ->defaultTrue()
                            ->end()
                            ->booleanNode('read_metadata_cache')
                                ->defaultFalse()
                            ->end()
                            ->integerNode('read_retries')
                                ->defaultNull()
                            ->end()
                            ->integerNode('write_retries')
                                ->defaultNull()
                            ->end()
                            ->integerNode('call_retries')
                                ->defaultNull()
                            ->end()
                            ->integerNode('max_message_size')
                                ->defaultNull()
                            ->end()
                            ->integerNode('max_pages')
                                ->defaultNull()
                            ->end()
                            ->integerNode('max_empty_pages')
                                ->defaultNull()
                            ->end()
                            ->floatNode('session_timeout')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('recreate_expired_session')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('renew_security_token')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('reactivate_session')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('verify_application_uri')
                                ->defaultNull()
                            ->end()
                            ->booleanNode('auto_connect')
                                ->defaultFalse()
                            ->end()
                            ->arrayNode('subscriptions')
                                ->arrayPrototype()
                                    ->children()
                                        ->floatNode('publishing_interval')
                                            ->defaultValue(500.0)
                                        ->end()
                                        ->integerNode('max_keep_alive_count')
                                            ->defaultValue(5)
                                        ->end()
                                        ->integerNode('lifetime_count')->end()
                                        ->integerNode('max_notifications_per_publish')->end()
                                        ->integerNode('priority')->end()
                                        ->arrayNode('monitored_items')
                                            ->arrayPrototype()
                                                ->children()
                                                    ->scalarNode('node_id')
                                                        ->isRequired()
                                                    ->end()
                                                    ->integerNode('client_handle')
                                                        ->isRequired()
                                                    ->end()
                                                    ->integerNode('attribute_id')->end()
                                                    ->floatNode('sampling_interval')->end()
                                                    ->integerNode('queue_size')->end()
                                                ->end()
                                            ->end()
                                        ->end()
                                        ->arrayNode('event_monitored_items')
                                            ->arrayPrototype()
                                                ->children()
                                                    ->scalarNode('node_id')
                                                        ->isRequired()
                                                    ->end()
                                                    ->integerNode('client_handle')
                                                        ->isRequired()
                                                    ->end()
                                                    ->arrayNode('select_fields')
                                                        ->scalarPrototype()->end()
                                                        ->defaultValue(['EventId', 'EventType', 'SourceName', 'Time', 'Message', 'Severity'])
                                                    ->end()
                                                ->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param array $config
     * @param ContainerConfigurator $container
     * @param ContainerBuilder $builder
     * @return void
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $opcuaConfig = [
            'default' => $config['default'],
            'session_manager' => $config['session_manager'],
            'connections' => $config['connections'],
        ];

        $logChannel = $config['session_manager']['log_channel'] ?? null;
        $loggerServiceId = $logChannel !== null ? 'monolog.logger.' . $logChannel : 'logger';
        $cachePool = $config['session_manager']['cache_pool'] ?? 'cache.app';

        $services->set('php_opcua.psr16_cache', Psr16Cache::class)
            ->args([new Reference($cachePool)]);

        $loggerResolverRef = $this->registerLoggerResolver($builder, $config['connections']);

        $services->set(OpcuaManager::class)
            ->args([
                $opcuaConfig,
                new Reference($loggerServiceId),
                new Reference('php_opcua.psr16_cache'),
                new Reference(EventDispatcherInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
                $loggerResolverRef,
            ])
            ->public();

        $services->alias('opcua', OpcuaManager::class)
            ->public();

        $builder->register(OpcUaClientInterface::class)
            ->setFactory([new Reference(OpcuaManager::class), 'connection'])
            ->addArgument(null)
            ->setPublic(true);

        $services->set(SessionCommand::class)
            ->args([
                $config['session_manager'],
                $config['connections'],
                new Reference($loggerServiceId),
                new Reference('php_opcua.psr16_cache'),
                new Reference(EventDispatcherInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ])
            ->tag('console.command');
    }

    private function registerLoggerResolver(ContainerBuilder $builder, array $connections): ?Reference
    {
        $channels = [];
        foreach ($connections as $conn) {
            $channel = $conn['log_channel'] ?? null;
            if (is_string($channel) && $channel !== '' && !in_array($channel, $channels, true)) {
                $channels[] = $channel;
            }
        }

        if ($channels === []) {
            return null;
        }

        $locatorMap = [];
        foreach ($channels as $channel) {
            $locatorMap[$channel] = new ServiceClosureArgument(
                new Reference(
                    'monolog.logger.' . $channel,
                    ContainerInterface::NULL_ON_INVALID_REFERENCE,
                ),
            );
        }

        $locatorId = 'php_opcua.logger_locator';
        $locatorDef = (new Definition(ServiceLocator::class))
            ->setArguments([$locatorMap])
            ->addTag('container.service_locator');
        $builder->setDefinition($locatorId, $locatorDef);

        $resolverId = 'php_opcua.logger_resolver';
        $resolverDef = (new Definition(\Closure::class))
            ->setFactory([LoggerResolverFactory::class, 'create'])
            ->setArguments([new Reference($locatorId)]);
        $builder->setDefinition($resolverId, $resolverDef);

        return new Reference($resolverId);
    }
}
