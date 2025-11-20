<?php

namespace App\Controllers;

use App\Services\UserService;
use Framework\Request;
use InvalidArgumentException;

class UserController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Создать нового пользователя
     *
     * @param Request $request
     * @return array
     */
    public function create(Request $request): array
    {
        try {
            $data = [
                'name' => $request->input('name', ''),
                'email' => $request->input('email', ''),
            ];

            $user = $this->userService->createUser($data);

            http_response_code(201);
            return [
                'success' => true,
                'message' => 'Пользователь успешно создан',
                'data' => $user,
            ];
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            http_response_code(500);
            return [
                'success' => false,
                'message' => 'Произошла ошибка при создании пользователя',
            ];
        }
    }

    /**
     * Показать информацию о пользователе
     *
     * @param Request $request
     * @return array
     */
    public function show(Request $request): array
    {
        try {
            $id = (int) ($request->id ?? 0);

            if ($id <= 0) {
                http_response_code(400);
                return [
                    'success' => false,
                    'message' => 'Некорректный ID пользователя',
                ];
            }

            $user = $this->userService->getUserById($id);

            return [
                'success' => true,
                'data' => $user,
            ];
        } catch (InvalidArgumentException $e) {
            http_response_code(404);
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            http_response_code(500);
            return [
                'success' => false,
                'message' => 'Произошла ошибка при получении данных пользователя',
            ];
        }
    }
}
