#!/bin/sh
set -eu

cd /var/www/html

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod

member_count=$(php -r '
$url = parse_url(getenv("DATABASE_URL"));
$database = ltrim($url["path"], "/");
$port = $url["port"] ?? 3306;
$dsn = sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4", $url["host"], $port, $database);
$pdo = new PDO($dsn, rawurldecode($url["user"]), rawurldecode($url["pass"]));
echo $pdo->query("SELECT COUNT(*) FROM library_member")->fetchColumn();
')

if [ "$member_count" -eq 0 ]; then
    php bin/console doctrine:fixtures:load --no-interaction --env=prod
fi

exec apache2-foreground
