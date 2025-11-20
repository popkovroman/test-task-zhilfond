<?php

namespace App\Services;

use InvalidArgumentException;

class UserService
{
    private array $users = [];

    private int $nextId = 1;

    public function __construct()
    {
        $this->users[1] = [
            'id' => 1,
            'name' => 'Иван Иванович',
            'email' => 'ivan@example.com',
        ];
        $this->nextId = 2;
    }

    /**
     * Получить пользователя по ID
     *
     * @param int $id
     * @return array
     * @throws InvalidArgumentException
     */
    public function getUserById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException("ID пользователя должен быть положительным числом");
        }

        if (!isset($this->users[$id])) {
            throw new InvalidArgumentException("Пользователь с ID {$id} не найден");
        }

        return $this->users[$id];
    }

    /**
     * Создать нового пользователя
     *
     * @param array $data
     * @return array
     * @throws InvalidArgumentException
     */
    public function createUser(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');

        if (empty($name)) {
            throw new InvalidArgumentException("Имя пользователя обязательно для заполнения");
        }

        if (empty($email)) {
            throw new InvalidArgumentException("Email пользователя обязателен для заполнения");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Некорректный формат email: {$email}");
        }

        foreach ($this->users as $user) {
            if ($user['email'] === $email) {
                throw new InvalidArgumentException("Пользователь с email {$email} уже существует");
            }
        }

        $user = [
            'id' => $this->nextId++,
            'name' => $name,
            'email' => $email,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->users[$user['id']] = $user;

        return $user;
    }

    /**
     * Получить всех пользователей
     *
     * @return array
     */
    public function getAllUsers(): array
    {
        return array_values($this->users);
    }
}
