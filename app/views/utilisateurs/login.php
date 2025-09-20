<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - MoonERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        :root {
            --primary-color: #007bff;
            --background-color: #f4f6f9;
        }
        html, body {
            height: 100%;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--background-color);
            font-family: "Roboto", sans-serif;
        }
        .login-wrapper {
            max-width: 400px;
            width: 100%;
            padding: 15px;
        }
        .login-card {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
        }
        .login-header {
            text-align: center;
            padding: 2rem 1rem 1.5rem 1rem;
        }
        .login-header .logo-icon {
            font-size: 4rem;
            color: var(--primary-color);
        }
        .login-header h1 {
            font-weight: 700;
        }
        .form-control, .form-select {
            min-height: 48px;
            padding: 0.75rem 1rem;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.875em;
        }
        .footer-credits {
            text-align: center;
            margin-top: 2rem;
            color: #6c757d;
            font-size: 0.9rem;
        }
        .footer-credits a {
            color: #495057;
            font-weight: 600;
            text-decoration: none;
        }
        .footer-credits a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<br>
<br>
<br>
<br>
<br>
    <div class="login-wrapper">
        <div class="card login-card">
            <div class="login-header">
                <span class="material-icons logo-icon">nightlight_round</span>
                <h1 class="h3 mt-2">Bienvenue MoonERP</h1>
            </div>
            <div class="card-body px-4 pb-4">
                
                <form action="/utilisateurs/login" method="post">
                    <div class="mb-3">
                        <label for="user_id" class="form-label">Nom d'utilisateur</label>
                        <select id="user_id" name="user_id" class="form-select <?php echo (!empty($data['erreur_user'])) ? 'is-invalid' : ''; ?>">
                            <option value="" disabled selected>-- Sélectionnez votre nom --</option>
                            <?php foreach ($data['utilisateurs'] as $user): ?>
                                <option value="<?= $user['id'] ?>" <?= (isset($data['user_id']) && $data['user_id'] == $user['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['nom_complet']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?php echo $data['erreur_user'] ?? ''; ?></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="mot_de_passe" class="form-label">Mot de passe</label>
                        <input type="password" name="mot_de_passe" id="mot_de_passe" class="form-control <?php echo (!empty($data['erreur_mdp'])) ? 'is-invalid' : ''; ?>">
                        <div class="invalid-feedback"><?php echo $data['erreur_mdp'] ?? ''; ?></div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">Se connecter</button>
                    </div>
                </form>

            </div>
        </div>

        <div class="footer-credits">
            <p class="mb-1">
                Créé par <a href="https://sn-tech.xyz" target="_blank">Sn-tech</a>
            </p>
            <p class="mb-0">
                <a href="mailto:chaib.nassim@outlook.com">chaib.nassim@outlook.com</a> | 
                <a href="tel:+213666969319">+213 666-96-93-19</a>
            </p>
        </div>
    </div>
</body>
</html>