<?php // /app/views/notifications/index.php ?>

<div class="container-fluid py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><i class="material-icons me-2">notifications</i><?= htmlspecialchars($data['titre']); ?></h2>
            <a href="/notifications/marquer_tout_lu" class="btn btn-sm btn-primary">Marquer tout comme lu</a>
        </div>
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                <?php if (empty($data['notifications'])): ?>
                    <div class="list-group-item text-center p-5">
                        <p class="text-muted mb-0">Vous n'avez aucune notification.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($data['notifications'] as $notif): ?>
                        <?php
                            $icon = 'notifications';
                            $color = 'text-secondary';
                            switch ($notif['type']) {
                                case 'nouvelle_livraison':
                                    $icon = 'local_shipping';
                                    $color = 'text-primary';
                                    break;
                                case 'stock_faible':
                                    $icon = 'warning';
                                    $color = 'text-danger';
                                    break;
                            }
                            $is_unread_class = $notif['est_lu'] == 0 ? 'list-group-item-light fw-bold' : '';
                        ?>
                        <a href="<?= htmlspecialchars($notif['lien']); ?>" class="list-group-item list-group-item-action <?= $is_unread_class; ?>">
                            <div class="d-flex w-100 align-items-center">
                                <span class="material-icons me-3 <?= $color; ?>"><?= $icon; ?></span>
                                <div class="flex-grow-1">
                                    <p class="mb-0"><?= htmlspecialchars($notif['message']); ?></p>
                                    <small class="text-muted"><?= date('d/m/Y à H:i', strtotime($notif['date_creation'])); ?></small>
                                </div>
                                <?php if($notif['est_lu'] == 0): ?>
                                    <span class="badge bg-primary rounded-pill">Nouveau</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>