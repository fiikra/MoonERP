<?php
// /app/views/pos/selection_emplacement.php

// Préparation des variables depuis le contrôleur
$titre = $data['titre'] ?? 'Sélection Emplacement';
$emplacements = $data['emplacements'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre); ?> - MoonERP 🌙</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f5f7f9; /* Même fond que le POS */
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Liberation Sans", sans-serif;
        }
        .header-logo {
            background-color: #2c3e50; /* Même fond que la barre latérale */
            padding: 1rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        .header-logo a {
            font-size: 1.5rem;
            color: #fff;
            font-weight: 700;
            text-decoration: none;
        }
        .main-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
        }
        .selection-card {
            width: 100%;
            max-width: 28rem;
        }
    </style>
</head>
<body>

    <div class="main-container">
        <div class="header-logo">
            <a href="/dashboard">Moon<strong>ERP 🌙</strong></a>
        </div>

        <div class="card shadow-lg selection-card">
            <div class="card-body p-4 p-md-5 text-center">
                <h3 class="card-title mb-3">Sélectionner votre emplacement</h3>
                <p class="text-muted">Choisissez le magasin ou le dépôt depuis lequel vous allez effectuer des ventes.</p>
                
                <?php if (!empty($emplacements)): ?>
                    <form action="/pos/selectionner" method="post" class="mt-4">
                        <div class="mb-3">
                            <select name="emplacement_id" class="form-select form-select-lg" required>
                                <option value="" disabled selected>-- Choisir un emplacement --</option>
                                <?php foreach($emplacements as $emp): ?>
                                    <option value="<?= $emp['id']; ?>"><?= htmlspecialchars($emp['nom']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100">Commencer à Vendre</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning mt-4">
                        <strong>Aucun emplacement ne vous est assigné.</strong>
                        <p class="mb-0">Veuillez contacter un administrateur.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

</body>
</html>