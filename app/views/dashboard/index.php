<section class="page-heading">
    <div>
        <span class="eyebrow"><?= escape(tr('dashboard.eyebrow')) ?></span>
        <h1><?= escape(tr('dashboard.greeting', ['{name}' => $user['nom']])) ?></h1>
        <p>
            <?php if ($user['role'] === 'gestionnaire'): ?>
                <?= escape(tr('dashboard.subtitle_manager')) ?>
            <?php else: ?>
                <?= escape(tr('dashboard.subtitle_admin')) ?>
            <?php endif; ?>
        </p>
    </div>
    <span class="role-badge"><?= escape(ucfirst($user['role'])) ?></span>
</section>

<?php if ($dashboardError !== ''): ?>
    <section class="dashboard-state dashboard-state-error" role="alert">
        <h2>Tableau de bord indisponible</h2>
        <p><?= escape($dashboardError) ?></p>
        <a class="btn btn-emerald" href="/dashboard">Réessayer</a>
    </section>
<?php else: ?>
    <?php
    $notificationsEnabled = (int) ($preferences['notifications'] ?? 1) === 1;
    $lowStockCount = (int) ($dashboardAlerts['lowStockCount'] ?? 0);
    $lateOrderCount = (int) ($dashboardAlerts['lateOrderCount'] ?? 0);
    ?>
    <?php if ($notificationsEnabled): ?>
        <section class="dashboard-section" aria-labelledby="dashboard-alerts-title">
            <div class="section-heading">
                <div>
                    <h2 id="dashboard-alerts-title"><?= escape(tr('dashboard.alerts_title')) ?></h2>
                    <p><?= escape(tr('dashboard.alerts_note')) ?></p>
                </div>
            </div>
            <?php if ($lowStockCount === 0 && $lateOrderCount === 0): ?>
                <div class="alert alert-success" role="status">
                    <span class="alert-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false">
                            <path d="M20 6 9 17l-5-5"></path>
                        </svg>
                    </span>
                    <?= escape(tr('dashboard.no_alerts')) ?>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php if ($lowStockCount > 0): ?>
                        <div class="col-12 col-lg-6">
                            <article class="table-card p-3 p-md-4 h-100" aria-labelledby="alert-stock-title">
                                <div class="d-flex gap-3 align-items-start">
                                    <span class="alert-icon" aria-hidden="true">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false">
                                            <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
                                            <path d="M12 9v4"></path><path d="M12 17h.01"></path>
                                        </svg>
                                    </span>
                                    <div>
                                        <h3 class="h5" id="alert-stock-title"><?= escape(tr('dashboard.alert_stock_title')) ?></h3>
                                        <p><?= escape(tr('dashboard.alert_stock_text', ['{count}' => (string) $lowStockCount])) ?></p>
                                        <a class="text-link" href="/produits?stock=bas">
                                            <?= escape(tr('dashboard.alert_stock_link')) ?> <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endif; ?>
                    <?php if ($lateOrderCount > 0): ?>
                        <div class="col-12 col-lg-6">
                            <article class="table-card p-3 p-md-4 h-100" aria-labelledby="alert-late-title">
                                <div class="d-flex gap-3 align-items-start">
                                    <span class="alert-icon" aria-hidden="true">
                                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false">
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path d="M12 7v5l3 2"></path>
                                        </svg>
                                    </span>
                                    <div>
                                        <h3 class="h5" id="alert-late-title"><?= escape(tr('dashboard.alert_late_title')) ?></h3>
                                        <p><?= escape(tr('dashboard.alert_late_text', ['{count}' => (string) $lateOrderCount])) ?></p>
                                        <a class="text-link" href="/commandes?paiement=en_retard">
                                            <?= escape(tr('dashboard.alert_late_link')) ?> <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="dashboard-section" aria-labelledby="dashboard-alerts-off-title">
            <div class="section-heading">
                <div>
                    <h2 id="dashboard-alerts-off-title"><?= escape(tr('dashboard.alerts_title')) ?></h2>
                </div>
            </div>
            <div class="alert alert-info" role="status">
                <?= escape(tr('dashboard.notifications_off')) ?>
                <a href="/preferences"><?= escape(tr('dashboard.notifications_off_link')) ?></a>
            </div>
        </section>
    <?php endif; ?>
    <?php
    $dailyOrders = $dashboardMetrics['dailyOrders'] ?? [];
    $maximumDailyOrders = max(1, max(array_column($dailyOrders, 'count') ?: [0]));
    ?>
    <section class="dashboard-section" aria-labelledby="dashboard-stats-title">
        <div class="section-heading">
            <div>
                <h2 id="dashboard-stats-title"><?= escape(tr('dashboard.stats_title')) ?></h2>
                <p><?= escape(tr('dashboard.stats_note')) ?></p>
            </div>
            <?php if ($user['role'] === 'administrateur'): ?>
                <a class="text-link" href="/admin/utilisateurs">
                    <?= escape(tr('dashboard.accounts_link')) ?> <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card stat-card-primary">
                    <span class="stat-label"><?= escape(tr('dashboard.clients')) ?></span>
                    <strong class="stat-value"><?= (int) $dashboardMetrics['clientCount'] ?></strong>
                    <span class="stat-note"><?= escape(tr('dashboard.clients_note')) ?></span>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label"><?= escape(tr('dashboard.orders_today')) ?></span>
                    <strong class="stat-value"><?= (int) $dashboardMetrics['ordersToday'] ?></strong>
                    <a class="stat-note" href="/commandes"><?= escape(tr('dashboard.orders_today_link')) ?></a>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label"><?= escape(tr('dashboard.pending')) ?></span>
                    <strong class="stat-value"><?= (int) $dashboardMetrics['pendingOrders'] ?></strong>
                    <a class="stat-note" href="/commandes?statut=en_attente"><?= escape(tr('dashboard.pending_link')) ?></a>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label"><?= escape(tr('dashboard.confirmed_value')) ?></span>
                    <strong class="stat-value"><?= number_format((int) $dashboardMetrics['confirmedOrderValue'], 0, ',', ' ') ?> Ar</strong>
                    <span class="stat-note"><?= escape(tr('dashboard.confirmed_note')) ?></span>
                </article>
            </div>
        </div>
    </section>

    <section class="dashboard-section" aria-labelledby="orders-chart-title">
        <div class="section-heading">
            <div>
                <h2 id="orders-chart-title"><?= escape(tr('dashboard.chart_title')) ?></h2>
                <p><?= escape(tr('dashboard.chart_note')) ?></p>
            </div>
        </div>
        <?php if (array_sum(array_column($dailyOrders, 'count')) === 0): ?>
            <p class="alert alert-info" role="status"><?= escape(tr('dashboard.no_order_days')) ?></p>
        <?php endif; ?>
        <ol class="orders-chart" aria-label="Nombre de commandes par jour">
            <?php foreach ($dailyOrders as $day): ?>
                <li>
                    <span class="orders-chart-date"><?= escape($day['label']) ?></span>
                    <div class="orders-chart-track">
                        <span class="orders-chart-bar"
                            style="--order-bar-height: <?= (int) round($day['count'] / $maximumDailyOrders * 100) ?>%"
                            aria-hidden="true"></span>
                    </div>
                    <strong><?= (int) $day['count'] ?></strong>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <?php if ($user['role'] === 'administrateur'): ?>
        <section class="dashboard-section">
            <div class="section-heading">
                <div>
                    <h2><?= escape(tr('dashboard.accounts_title')) ?></h2>
                    <p><?= escape(tr('dashboard.accounts_note')) ?></p>
                </div>
            </div>

            <div class="table-tools">
                <label class="visually-hidden" for="user-search">Rechercher un compte</label>
                <input class="form-control" id="user-search" type="search" placeholder="Rechercher un nom ou un e-mail" data-table-search>
                <label class="visually-hidden" for="user-role-filter">Filtrer par rôle</label>
                <select class="form-select" id="user-role-filter" data-table-role-filter>
                    <option value="">Tous les rôles</option>
                    <option value="administrateur">Administrateur</option>
                    <option value="gestionnaire">Gestionnaire</option>
                    <option value="utilisateur">Utilisateur</option>
                </select>
            </div>

            <div class="table-responsive table-card">
                <table class="table align-middle mb-0" data-user-table>
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Adresse e-mail</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Création</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latestUsers as $account): ?>
                            <tr data-role="<?= escape($account['role']) ?>" data-search-values="<?= escape(strtolower($account['nom'] . ' ' . $account['email'])) ?>">
                                <td class="table-primary-value"><?= escape($account['nom']) ?></td>
                                <td><?= escape($account['email']) ?></td>
                                <td><span class="table-role"><?= escape(ucfirst($account['role'])) ?></span></td>
                                <td><?= escape($account['date_creation']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr data-table-empty <?= $latestUsers ? 'hidden' : '' ?>>
                            <td colspan="4" class="table-empty">
                                <?= $latestUsers ? 'Aucun compte ne correspond à la recherche.' : 'Aucun compte récent.' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
