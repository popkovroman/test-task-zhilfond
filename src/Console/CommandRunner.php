<?php

namespace Framework\Console;

use Framework\ServiceContainer;

class CommandRunner
{
    private $container;
    private $commands = [];

    /**
     * @param ServiceContainer $container
     */
    public function __construct(ServiceContainer $container)
    {
        $this->container = $container;
    }

    /**
     * Зарегистрировать команду
     * 
     * @param string|Command $command
     */
    public function register($command): void
    {
        if (is_string($command)) {
            $command = $this->container->get($command);
        }

        $this->commands[$command->getName()] = $command;
    }

    /**
     * Запустить команду
     * 
     * @param array $argv
     * @return int
     */
    public function run(array $argv): int
    {
        array_shift($argv);

        if (empty($argv)) {
            $this->showHelp();
            return 0;
        }

        $commandName = $argv[0];

        if ($commandName === 'list' || $commandName === 'help') {
            $this->showHelp();
            return 0;
        }

        if (!isset($this->commands[$commandName])) {
            echo "Команда '{$commandName}' не найдена.\n";
            echo "Используйте 'list' для просмотра доступных команд.\n";
            return 1;
        }

        $command = $this->commands[$commandName];

        [$arguments, $options] = $this->parseArguments(array_slice($argv, 1));

        try {
            return $command->execute($arguments, $options);
        } catch (\Exception $e) {
            echo "Ошибка выполнения команды: " . $e->getMessage() . "\n";
            return 1;
        }
    }

    /**
     * Показать список доступных команд
     * @return void
     */
    private function showHelp(): void
    {
        echo "Доступные команды:\n\n";

        foreach ($this->commands as $command) {
            $name = $command->getName();
            $description = $command->getDescription();
            echo "  {$name}\n";
            if ($description) {
                echo "    {$description}\n";
            }
            echo "\n";
        }
    }

    /**
     * Распарсить аргументы командной строки
     * 
     * @param array $args
     * @return array
     */
    private function parseArguments(array $args): array
    {
        $arguments = [];
        $options = [];

        foreach ($args as $arg) {
            if (strpos($arg, '--') === 0) {
                $arg = substr($arg, 2);

                if (strpos($arg, '=') !== false) {
                    [$key, $value] = explode('=', $arg, 2);
                    $options[$key] = $value;
                } else {
                    $options[$arg] = true;
                }
            }
            else {
                $arguments[] = $arg;
            }
        }

        return [$arguments, $options];
    }
}



