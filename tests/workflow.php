<?php
if (PHP_SAPI !== 'cli' || getenv('SUWASEWANA_TEST') !== '1') {
    exit('Use an isolated demo database.');
}
require __DIR__ . '/../app/bootstrap.php';
$db = new Database();
function check($value)
{
    if (!$value) {
        throw new Exception('Workflow assertion failed');
    }
}
function account($id)
{
    global $db;
    $user = $db->run('SELECT * FROM users WHERE id=?', [$id])[0];
    check(password_verify('12345678', $user['password_hash']));
    return new Portal($db, $user);
}
$family = account(1);
$admin = account(2);
$nurse = account(3);
$slot = $db->run(
    'SELECT id FROM slots WHERE caregiver=3 AND starts>NOW() AND id NOT IN (SELECT reserved FROM bookings WHERE reserved IS NOT NULL) LIMIT 1',
)[0]['id'];
$form = [
    'slot' => $slot,
    'service' => 1,
    'phone' => '0000000000',
    'patient' => 'Workflow Test',
    'address' => 'Sample',
];
$_POST = $form;
$family->submit('book');
try {
    $family->submit('book');
    throw new Exception('Duplicate allowed');
} catch (PDOException $e) {
    check((int) ($e->errorInfo[1] ?? 0) === 1062);
}
function transition($actor, $status)
{
    global $slot, $db;
    $id = $db->run('SELECT id FROM bookings WHERE reserved=?', [$slot])[0]['id'];
    $_POST = ['booking' => $id, 'status' => $status];
    $actor->submit('status');
}
try {
    transition($family, 'Confirmed');
    throw new Exception('Role bypass');
} catch (DomainException) {
}
transition($admin, 'Confirmed');
check(count($nurse->visits()) > 0);
transition($family, 'Cancelled');
$_POST = $form;
$family->submit('book');
transition($admin, 'Declined');
$db->run("DELETE FROM bookings WHERE slot=? AND patient='Workflow Test'", [$slot]);
echo "Workflow passed\n";
