<?php
$isEditingOrder = $orderId !== null;
$isRegularUser = $user !== null && $user['role'] === 'utilisateur';
$lineValues = $formValues['lignes'] ?? [['produit_id' => '', 'places' => []]];
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">Réservations</span>
        <h1><?= escape($pageTitle) ?></h1>
        <p>Choisissez un départ puis les sièges disponibles. Une réservation en attente bloque déjà ses places.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= $isEditingOrder ? '/commandes/' . (int) $orderId : '/commandes' ?>">Annuler</a>
</section>

<section class="dashboard-section">
    <?php if (!$products): ?>
        <div class="alert alert-info" role="status">Aucun départ avec des places réservables n'est disponible.</div>
    <?php endif; ?>
    <?php if (!$isRegularUser && !$clients): ?>
        <div class="alert alert-info" role="status">Aucun client n'est disponible pour cette réservation.</div>
    <?php endif; ?>

    <form method="post" action="<?= $isEditingOrder ? '/commandes/' . (int) $orderId . '/modifier' : '/commandes' ?>"
        class="auth-form table-card p-3 p-md-4" data-loading data-loading-label="Enregistrement...">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <?php if (!$isEditingOrder): ?>
            <input type="hidden" name="idempotency_token" value="<?= escape($formValues['idempotency_token'] ?? '') ?>">
        <?php endif; ?>
        <div class="mb-4">
            <?php if ($isRegularUser): ?>
                <span class="form-label d-block">Client</span>
                <p class="mb-0"><?= escape($user['nom']) ?></p>
                <input type="hidden" name="client_id" value="<?= escape($formValues['client_id'] ?? '') ?>">
            <?php else: ?>
                <label class="form-label" for="order-client">Client <span aria-hidden="true">*</span></label>
                <select class="form-select" id="order-client" name="client_id" required>
                    <option value="">Choisir un client</option>
                    <?php foreach ($clients as $item): ?>
                        <option value="<?= (int) $item['id'] ?>" <?= (string) ($formValues['client_id'] ?? '') === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= escape($item['nom']) ?> — <?= escape($item['telephone'] ?? '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <fieldset class="mb-3">
            <legend class="form-label">Voyages et sièges <span aria-hidden="true">*</span></legend>
            <div data-order-lines data-next-index="<?= count($lineValues) ?>">
                <?php foreach ($lineValues as $index => $line): ?>
                    <?php $selectedSeats = array_map('intval', $line['places'] ?? []); ?>
                    <div class="order-line-row" data-order-line>
                        <div>
                            <label class="visually-hidden" for="order-product-<?= (int) $index ?>">Voyage</label>
                            <select class="form-select" id="order-product-<?= (int) $index ?>"
                                name="lignes[<?= (int) $index ?>][produit_id]" data-order-product required>
                                <option value="">Choisir un départ</option>
                                <?php foreach ($products as $item): ?>
                                    <option value="<?= (int) $item['id'] ?>" <?= (string) ($line['produit_id'] ?? '') === (string) $item['id'] ? 'selected' : '' ?>>
                                        <?= escape($item['nom']) ?> · <?= escape($item['date_depart']) ?> · <?= number_format((int) $item['prix'], 0, ',', ' ') ?> Ar
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="seat-groups mt-2">
                                <?php foreach ($products as $item): ?>
                                    <?php $availableSeats = $availableSeatsByProduct[(int) $item['id']] ?? []; ?>
                                    <fieldset data-seat-group data-product-id="<?= (int) $item['id'] ?>"
                                        <?= (string) ($line['produit_id'] ?? '') !== (string) $item['id'] ? 'hidden' : '' ?>>
                                        <legend class="form-label">Places disponibles pour <?= escape($item['nom']) ?></legend>
                                        <?php if (!$availableSeats && (string) ($line['produit_id'] ?? '') === (string) $item['id']): ?>
                                            <p class="text-secondary mb-2">Aucune place disponible.</p>
                                        <?php endif; ?>
                                        <div class="seat-choice-list">
                                            <?php foreach ($availableSeats as $seatNumber): ?>
                                                <label class="seat-choice" for="seat-<?= (int) $index ?>-<?= (int) $item['id'] ?>-<?= (int) $seatNumber ?>">
                                                    <input id="seat-<?= (int) $index ?>-<?= (int) $item['id'] ?>-<?= (int) $seatNumber ?>"
                                                        type="checkbox" name="lignes[<?= (int) $index ?>][places][]"
                                                        value="<?= (int) $seatNumber ?>" data-order-seat
                                                        <?= (string) ($line['produit_id'] ?? '') === (string) $item['id']
                                                            && in_array($seatNumber, $selectedSeats, true)
                                                                ? 'checked'
                                                                : '' ?>>
                                                    <span>Siège <?= (int) $seatNumber ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </fieldset>
                                <?php endforeach; ?>
                            </div>
                            <p class="form-text mb-0" data-order-seat-count aria-live="polite">
                                <?= count($selectedSeats) ?> siège<?= count($selectedSeats) === 1 ? '' : 's' ?> sélectionné<?= count($selectedSeats) === 1 ? '' : 's' ?>.
                            </p>
                        </div>
                        <button class="btn btn-outline-danger" type="button" data-remove-order-line aria-label="Retirer ce voyage">Retirer</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-outline-secondary mt-2" type="button" data-add-order-line>Ajouter un voyage</button>
            <p class="visually-hidden" data-order-lines-status aria-live="polite"></p>
        </fieldset>

        <template data-order-line-template>
            <div class="order-line-row" data-order-line>
                <div>
                    <label class="visually-hidden" for="order-product-__index__">Voyage</label>
                    <select class="form-select" id="order-product-__index__"
                        name="lignes[__index__][produit_id]" data-order-product required>
                        <option value="">Choisir un départ</option>
                        <?php foreach ($products as $item): ?>
                            <option value="<?= (int) $item['id'] ?>">
                                <?= escape($item['nom']) ?> · <?= escape($item['date_depart']) ?> · <?= number_format((int) $item['prix'], 0, ',', ' ') ?> Ar
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="seat-groups mt-2">
                        <?php foreach ($products as $item): ?>
                            <?php $availableSeats = $availableSeatsByProduct[(int) $item['id']] ?? []; ?>
                            <fieldset data-seat-group data-product-id="<?= (int) $item['id'] ?>" hidden>
                                <legend class="form-label">Places disponibles pour <?= escape($item['nom']) ?></legend>
                                <?php if (!$availableSeats): ?>
                                    <p class="text-secondary mb-2">Aucune place disponible.</p>
                                <?php endif; ?>
                                <div class="seat-choice-list">
                                    <?php foreach ($availableSeats as $seatNumber): ?>
                                        <label class="seat-choice" for="seat-__index__-<?= (int) $item['id'] ?>-<?= (int) $seatNumber ?>">
                                            <input id="seat-__index__-<?= (int) $item['id'] ?>-<?= (int) $seatNumber ?>"
                                                type="checkbox" name="lignes[__index__][places][]"
                                                value="<?= (int) $seatNumber ?>" data-order-seat>
                                            <span>Siège <?= (int) $seatNumber ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-text mb-0" data-order-seat-count aria-live="polite">0 siège sélectionné.</p>
                </div>
                <button class="btn btn-outline-danger" type="button" data-remove-order-line aria-label="Retirer ce voyage">Retirer</button>
            </div>
        </template>
        <button class="btn btn-success" type="submit" <?= !$products || (!$isRegularUser && !$clients) ? 'disabled' : '' ?>>Enregistrer la réservation</button>
    </form>
</section>
