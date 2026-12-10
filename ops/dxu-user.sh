#!/usr/bin/env bash
# Создать или обновить пользователя админки dxu.uz. Пароль вводится скрыто и в логи не попадает.
# Запуск на сервере: ~/bin/dxu-user.sh
set -euo pipefail

read -rp "Email для входа: " EMAIL
[[ "$EMAIL" == *@*.* ]] || { echo "Это не похоже на email"; exit 1; }
read -rp "Имя (как показывать в админке): " NAME
read -rp "Роль — admin (всё), manager (только заказы) или registry (только реестр) [admin]: " ROLE
ROLE=${ROLE:-admin}
[[ "$ROLE" == admin || "$ROLE" == manager || "$ROLE" == registry ]] || { echo "Роль: admin, manager или registry"; exit 1; }
read -rsp "Пароль (не меньше 10 символов): " P1; echo
read -rsp "Повторите пароль: " P2; echo
[[ "$P1" == "$P2" ]] || { echo "Пароли не совпали"; exit 1; }
(( ${#P1} >= 10 )) || { echo "Пароль короче 10 символов"; exit 1; }

# данные — через stdin, чтобы пароль не светился в списке процессов
printf '%s\n%s\n%s\n%s' "$EMAIL" "$NAME" "$ROLE" "$P1" | docker exec -i dxu-back-1 php artisan tinker --execute='
[$email, $name, $role, $pass] = array_map("trim", explode("\n", stream_get_contents(STDIN), 4));
$u = App\Models\User::firstOrNew(["email" => $email]);
$new = ! $u->exists;
$u->fill(["name" => $name ?: $email, "role" => $role, "password" => $pass])->save();
$u->tokens()->delete();
echo ($new ? "Создан" : "Обновлён")." пользователь {$email} (роль {$role})".PHP_EOL;
'
