<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title) ?> · Suwasewana Admin</title>
        <link rel="stylesheet" href="assets/admin.css">
        <script defer src="assets/jquery.js"></script>
        <script defer src="assets/admin.js"></script>
    </head>
    <body>
        <aside>
            <a class="logo" href="?page=dashboard"><?php require __DIR__ . '/brand.php'; ?></a>
            <small>Workspace</small>
            <nav>
                <?php foreach ($sections as $key => $label): ?>
                <a class="<?= $key === $area ? 'current' : '' ?>" href="<?= linkTo($key) ?>"><?= icon($key) . $label ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="bottom">
                <a href="./">View website ↗</a>
                <form method="post">
                    <?php token(); ?>
                    <button name="action" value="logout">Sign out</button>
                </form>
            </div>
        </aside>
        <main>
            <header><span>Administration &nbsp; / &nbsp; <?= $sections[$area] ?></span>
                <div class="identity"><strong><?= e($user['name']) ?></strong>
                    <a href="<?= linkTo('users', $user['id']) ?>"><?= e( strtoupper(substr($user['name'], 0, 1)), ) ?></a>
                </div>
            </header>
            <div class="content">
                <div class="heading">
                    <div><small><?= date('l, j F Y') ?> · Colombo</small>
                        <h1><?= $title ?></h1>
                    </div>
                    <?php if ($area === 'cms'): ?>
                    <a class="btn" href="<?= e($base) ?><?= $editing ? '' : '&amp;id=0' ?>"><?= $editing ? '← Back to list' : '＋ Add '.$singular ?></a>
                    <?php elseif ($area === 'inbox'): ?>
                    <a href="?page=contact">Contact page ↗</a>
                    <?php elseif ($editing): ?>
                    <a href="<?= linkTo($area) ?>">← Back to <?= $area ?></a>
                    <?php else: ?>
                    <a class="btn" href="<?= linkTo($kind, 0) ?>">＋ Add <?= $labels[$kind] ?></a>
                    <?php endif; ?>
                </div>
                <?php if ($message): ?>
                <p role="alert"><?= e($message) ?></p>
                <?php endif; ?>
                <?php if ($area === 'cms'):
                    require __DIR__ . '/cms.php';
                elseif ($area === 'inbox'):
                    require __DIR__ . '/inbox.php';
                elseif ($editing):
                    require __DIR__ . '/admin-form.php';
                else:

                    if ($overview): ?>
                <div class="stats">
                    <?php foreach ($counts as $key => $count): ?>
                    <a href="<?= linkTo($key) ?>">
                        <div><?= icon($key) ?> ↗</div>
                        <strong><?= $count ?></strong><?= $key === 'services' ? 'Active services' : $sections[$key] ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <section class="summary">
                    <div>
                        <h2>Visit status</h2><span><?= $statuses['Requested'] ?? 0 ?> awaiting a decision</span>
                    </div>
                    <div class="segments">
                        <?php foreach (['Requested', 'Confirmed', 'Completed', 'Cancelled', 'Declined'] as $state): ?>
                        <a href="<?= linkTo('bookings') ?>&filter=<?= $state ?>"><strong><?= $statuses[$state] ?? 0 ?></strong><span
                                class="pill <?= $state ?>"><?= $state ?></span></a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php
                    endif;
                    ?>
                <section>
                    <div class="tools">
                        <h2><?= $overview ? 'Booking queue' : $sections[$area] . ' (' . count($rows) . ')' ?></h2>
                        <?php if ($overview): ?>
                        <a href="<?= linkTo('bookings') ?>">All bookings ↗</a>
                        <?php else: ?>
                        <input id="search" placeholder="Search <?= $area ?>" type="search"
                            aria-label="Search <?= $area ?>">
                        <?php if ($kind === 'bookings'): ?>
                        <select id="filter" aria-label="Status"><option value="">All statuses</option>
                            <?php foreach (['Requested', 'Confirmed', 'Completed', 'Cancelled', 'Declined'] as $s): ?>
            <option <?= $filter === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif;
        endif; ?>
                    </div>
                    <div class="table">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach (
                                        match ($kind) {
                                            'bookings' => ['Patient', 'Visit', 'Caregiver', 'Status'],
                                            'users' => ['Name', 'Email', 'Role'],
                                            'caregivers' => ['Name', 'Specialty', 'Services'],
                                            'services' => ['Service', 'Hourly rate', 'Visibility'],
                                        }
                                        as $column
                                    ): ?>
                                    <th><?= $column ?></th>
                                    <?php endforeach; ?>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overview ? array_slice($rows, 0, 6) : $rows as $row):

                                    $url = linkTo($kind, $row['id']);
                                    $name = $row['name'] ?? $row['patient'];
                                    ?>
                                <tr data-status="<?= e($row['status'] ?? '') ?>">
                                    <td>
                                        <a class="person" href="<?= $url ?>">
                                            <?php if ($row['photo']): ?>
                                            <img src="<?= photo($row['photo']) ?>" alt="">
                                            <?php else: ?><i><?= icon($kind) ?></i>
                                            <?php endif; ?>
                                            <div><?= e($name) ?><sub><?= e($row['email'] ?? '#' . $row['id']) ?></sub></div>
                                        </a>
                                    </td>
                                    <?php if ($kind === 'bookings'): ?>
                                    <td><?= e($row['serviceName']) ?><sub><?= when($row['starts']) ?></sub></td>
                                    <td><?= e($row['caregiver']) ?></td>
                                    <td><span class="pill <?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                                    <?php elseif ($kind === 'users'): ?>
                                    <td><?= e($row['email']) ?></td>
                                    <td><?= ucfirst($row['role']) ?></td>
                                    <?php elseif ($kind === 'caregivers'): ?>
                                    <td><?= e($row['specialty']) ?></td>
                                    <td><?= e($row['offerings']) ?></td>
                                    <?php else: ?>
                                    <td>Rs. <?= number_format($row['rate'], 2) ?></td>
                                    <td><?= $row['active'] ? 'Active' : 'Hidden' ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <div class="actions">
                                            <?php if ($kind === 'bookings' && in_array($row['status'], ['Requested', 'Confirmed'])): ?>
                                            <form method="post">
                                                <?php token(); ?>
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="booking" value="<?= $row['id'] ?>">
                                                <?php if ($row['status'] === 'Requested'):
                                                    if (
                                                        $row['canConfirm']
                                                    ): ?>
                                                <button name="status" value="Confirmed">Confirm</button>
                                                <?php endif; ?>
                                                <button name="status" value="Declined">Decline</button>
                                                <?php
                                                else:
                                                     ?>
                                                <button name="status" value="Cancelled">Cancel visit</button>
                                                <?php
                                                endif; ?>
                                            </form>
                                            <?php endif; ?>
                                            <a href="<?= $url ?>">Edit</a>
                                            <?php if (
                                                $row['canDelete']
                                            ): ?>
                                            <form method="post" action="<?= $url ?>" class="delete">
                                                <?php token(); ?>
                                                <button name="action" value="delete">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                                endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p id="empty" <?= $rows ? 'hidden' : '' ?>>No matching records.</p>
                </section>
                <?php
                endif; ?>
            </div>
        </main>
    </body>
</html>
