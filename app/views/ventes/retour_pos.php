<?php
// /app/views/ventes/retour_pos.php
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center mt-lg-5">
        <div class="col-lg-5 col-md-7">
            <div class="card shadow-lg">
                <div class="card-header text-center bg-gradient-primary text-white">
                    <h2 class="mb-0 text-black"><span class="material-icons" style="font-size: 1.5em; vertical-align: bottom; margin-right: 0.5rem;">assignment_return</span><?php echo htmlspecialchars($data['titre']); ?></h2>
                </div>
                <div class="card-body">
                    <p class="text-center text-muted mb-4">
                        Saisissez le numéro du ticket de caisse ou de la facture pour retrouver la vente originale.
                    </p>

                    <?php if (isset($_GET['erreur'])): ?>
                        <div class="alert alert-danger text-center">
                            <i class="material-icons me-2">error</i> Aucune vente trouvée pour ce numéro. Veuillez réessayer.
                        </div>
                    <?php endif; ?>

                    <form action="/ventes/traiterRetourPos" method="post">
                        <div class="mb-4">
                            <label for="numero_facture" class="form-label">Numéro du Ticket / Facture</label>
                            <input type="text" name="numero_facture" id="numero_facture" class="form-control form-control-lg text-center" required autofocus>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <span class="material-icons me-2">search</span> Retrouver la Vente
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>