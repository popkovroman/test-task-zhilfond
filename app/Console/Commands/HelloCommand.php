<?php

namespace App\Console\Commands;

use Framework\Console\Command;

class HelloCommand extends Command
{
    protected $name = 'hello';
    protected $description = 'Поздороваться с пользователем';

    /**
     * @param array $arguments
     * @param array $options
     * @return int
     */
    public function execute(array $arguments = [], array $options = []): int
    {
        $name = $options['name'] ?? $arguments[0] ?? 'Мир';
        
        echo "Привет, {$name}!\n";
        echo "Аргументы: " . implode(', ', $arguments) . "\n";
        echo "Опции: " . json_encode($options, JSON_UNESCAPED_UNICODE) . "\n";
        
        return 0;
    }
}

