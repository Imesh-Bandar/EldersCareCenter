<?php
// CLI only. Build outside the document root to keep SQL and first-login details private.
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__);
$target = realpath($argv[1] ?? '');
if (!$target || str_starts_with(strtolower($target), strtolower(dirname($root)))) {
    exit("Choose an existing directory outside htdocs.\n");
}
$build = $target . '/Suwasewana-InfinityFree';
$web = $build . '/htdocs';
if (file_exists($build)) exit("Select a fresh build directory.\n");
mkdir($web, 0700, true);
foreach (['app', 'views', 'public/assets'] as $folder) {
    $source = $root . '/' . $folder;
    $destination = $web . '/' . basename($folder);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        $out = $destination . substr($file->getPathname(), strlen($source));
        if (!is_dir(dirname($out))) mkdir(dirname($out), 0700, true);
        if (!copy($file->getPathname(), $out)) throw new RuntimeException('Copy failed.');
    }
}

$front = str_replace("__DIR__ . '/../", "__DIR__ . '/", file_get_contents($root . '/public/index.php'));
$front = str_replace('<?php', "<?php\nini_set('display_errors', '0');\n", $front);
file_put_contents($web . '/index.php', $front);
file_put_contents($web . '/.htaccess', "DirectoryIndex index.php\nRewriteEngine On\nRewriteRule ^(app|views)(/|$) - [F,L,NC]\n");
file_put_contents($web . '/app/hosting.php', <<<'CONFIG'
<?php
return [
    'host' => '', 'database' => '', 'username' => '', 'password' => '',
];
CONFIG);
$connection = $web . '/app/Core/Database.php';
$source = file_get_contents($connection);
$start = strpos($source, '$host =');
$end = strpos($source, '$this->connection = new PDO');
$source = substr($source, 0, $start) . <<<'CONFIG'
$config = require dirname(__DIR__) . '/hosting.php';
        if (in_array('', $config, true)) throw new RuntimeException('Hosting database configuration required.');
        $host = $config['host'];
        $database = $config['database'];
        $port = 3306;

CONFIG
    . substr($source, $end);
$source = str_replace(["getenv('DB_USER') ?: 'root'", "$" . "password === false ? 'root' : $" . "password"],
    ["\$config['username']", "\$config['password']"], $source);
file_put_contents($connection, $source);

// Only the catalogue and published seed content travel to the host. No demo identities or visits.
$sql = file_get_contents($root . '/database/suwasewana.sql');
$sql = substr($sql, strpos($sql, 'CREATE TABLE users'));
$sql = preg_replace('/-- Demo only.*?(?=INSERT INTO\s+services\s+VALUES)/s', '', $sql);
$sql = preg_replace('/INSERT INTO\s+skills\s+VALUES.*?(?=ALTER TABLE services)/s', '', $sql);
$sql = preg_replace('/^USE suwasewana;\s*/m', '', $sql);
$sql = str_replace('ENGINE = InnoDB;', 'ENGINE=InnoDB;', $sql);
$sql = str_replace('ENGINE=InnoDB;', 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;', $sql);
if (str_contains($sql,'@pw') || str_contains($sql,'@suwasewana.test')) throw new RuntimeException('Unexpected demo data.');
$login = 'admin@suwasewana.gt.tc';
$password = bin2hex(random_bytes(18));
$hash = password_hash($password, PASSWORD_DEFAULT);
$sql .= "\nINSERT INTO users (name,email,password_hash,role) VALUES ('Suwasewana Office','$login','$hash','admin');\n";
file_put_contents($build . '/database.sql', "SET NAMES utf8mb4;\n" . $sql);
file_put_contents($target . '/Suwasewana-first-login.txt', "Private. Do not upload.\n$login\n$password\nChange in Users after logging in.\n");
file_put_contents($build . '/README.txt', <<<'GUIDE'
Suwasewana for suwasewana.gt.tc
Use a fresh, empty database. Back up any existing files and data first.
Import database.sql into that database in phpMyAdmin. Do not upload SQL to the site.
In htdocs/app/hosting.php set the database host, full database name, username and password.
Upload only the contents of htdocs, including .htaccess, to the domain's htdocs.
Enable HTTPS and check that /app/hosting.php is forbidden. Use PHP 8.1+ with PDO MySQL.
Use the separate private first-login file. Change the administrator password under Users.
No demo caregivers or visits are included. Add real staff, services, rates and availability before accepting visits.
GUIDE);
echo "Hosting package built.\n";
