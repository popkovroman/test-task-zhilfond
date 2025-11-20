<?php

namespace Framework\Console;

abstract class Command
{
    protected $name;
    protected $description = '';

    /**
     * Получить имя команды
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Получить описание команды
     * 
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Выполнить команду
     * 
     * @param array $arguments
     * @param array $options
     * @return int
     */
    abstract public function execute(array $arguments = [], array $options = []): int;
}



