---
eyebrow: 'Docs · Recipes'
lede:    'Use the NodeIds, enumerations and structures of the OPC UA companion specifications — MachineTool, PackML, DI, and friends.'

see_also:
  - { href: 'https://github.com/php-opcua/opcua-client-nodeset', meta: 'external', label: 'opcua-client-nodeset' }
  - { href: '../operations/browsing.md',                         meta: '5 min' }

prev: { label: 'Multi-plant tenant',  href: './multi-plant-tenant.md' }
next: { label: 'Dev with Docker',     href: './dev-with-docker.md' }
---

# Using companion specs

OPC UA companion specifications define standard types for specific
industries: MachineTool, PackML, Robotics, DI (Device Information).
`opcua-client-nodeset` ships them as PHP classes:

| Class                 | Content                                                        |
| --------------------- | -------------------------------------------------------------- |
| `<Spec>NodeIds`       | The NodeIds of the specification, as constants                 |
| `Enums\*`             | Its enumerations, as PHP enums                                 |
| `Types\*`, `Codecs\*` | Its structures, as readonly DTOs, and the codecs to decode them |
| `<Spec>Registrar`     | Registers the codecs of the specification                      |

The namespace is `PhpOpcua\Nodeset\<Spec>`, for example
`PhpOpcua\Nodeset\MachineTool`.

## Install

<!-- @code-block language="bash" label="terminal" -->
```bash
composer require php-opcua/opcua-client-nodeset
```
<!-- @endcode-block -->

Nothing is registered automatically: you use the classes you need.

## Enumerations

Through the bundle an enumeration is read as its integer. Convert it with
the enum of the specification. This works in direct and in managed mode:

<!-- @code-block language="php" label="src/Command/PollMachineToolCommand.php" -->
```php
namespace App\Command;

use PhpOpcua\Nodeset\MachineTool\Enums\MachineOperationMode;
use PhpOpcua\SymfonyOpcua\OpcuaManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('machine:poll')]
final class PollMachineToolCommand extends Command
{
    public function __construct(private readonly OpcuaManager $opcua)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('mode-node', InputArgument::REQUIRED, 'NodeId of the OperationMode variable');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $value = $this->opcua->connect()->read($input->getArgument('mode-node'))->getValue();
        $mode = MachineOperationMode::tryFrom((int) $value);

        $output->writeln($mode?->name ?? 'unknown');

        return Command::SUCCESS;
    }
}
```
<!-- @endcode-block -->

Write an enumeration by passing the enum:

<!-- @code-block language="php" label="write an enum" -->
```php
$this->opcua->connect()->write($node, MachineOperationMode::Automatic->value, BuiltinType::Int32);
```
<!-- @endcode-block -->

## Structures

In **direct mode**, register the codecs on the connection. Structures are
then read as DTOs, and DTOs can be written:

<!-- @code-block language="php" label="structures, direct mode" -->
```php
use PhpOpcua\Nodeset\AMB\AMBRegistrar;

$client = $this->opcua->connect();

(new AMBRegistrar(namespaceArray: $client->read('i=2255')->getValue()))
    ->registerCodecs($client->getExtensionObjectRepository());

$name = $client->read('ns=2;s=Asset/Name')->getValue();   // NameNodeIdDataType
echo $name->Name->text;
```
<!-- @endcode-block -->

`i=2255` is the namespace table of the server. The registrar needs it
because each server assigns its own namespace indexes.

In **managed mode** the daemon decodes the values, and codecs registered in
the application do not reach it: a structure arrives as an
`ExtensionObject`. For connections that need DTOs, disable the session
manager.

## NodeIds

The constants use the namespace indexes of the specification file, which
may differ from those of your server. Check them against `i=2255` before
using them, or resolve the nodes by path:

<!-- @code-block language="php" label="resolve by path" -->
```php
$nodeId = $this->opcua->connect()->resolveNodeId('/Objects/2:Machines');
```
<!-- @endcode-block -->

## Proprietary specifications

If your vendor provides a NodeSet2.xml file, generate the same classes from
it with [`opcua-cli`](https://github.com/php-opcua/opcua-cli)
(`generate:nodeset`).

## Where to read next

- [opcua-client-nodeset documentation](https://github.com/php-opcua/opcua-client-nodeset) —
  the specifications included and what each one contains.
- [Production deployment](./production-deployment.md) — putting
  everything together.
