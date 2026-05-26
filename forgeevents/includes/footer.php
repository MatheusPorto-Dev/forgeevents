
</main><!-- fim do main -->

<!-- rodape -->
<footer class="forge-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-4">
                <h5 class="forge-footer-brand"><i class="fas fa-fire"></i> ForgeEvents</h5>
                <p style="color:#cccccc;font-size:0.9rem;">A plataforma de workshops práticos de oficina. Aprende fazendo, com profissionais da área.</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-warning fw-bold">Links Rápidos</h6>
                <ul class="list-unstyled">
                    <li><a href="index.php" class="forge-footer-link"><i class="fas fa-chevron-right"></i> Início</a></li>
                    <li><a href="events.php" class="forge-footer-link"><i class="fas fa-chevron-right"></i> Workshops</a></li>
                    <li><a href="login.php?tab=register" class="forge-footer-link"><i class="fas fa-chevron-right"></i> Criar conta</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="text-warning fw-bold">Contactos</h6>
                <p style="color:#cccccc;font-size:0.9rem;">
                    <i class="fas fa-envelope text-warning"></i> geral@forgeevents.pt<br>
                    <i class="fas fa-phone text-warning"></i> +351 910 000 000<br>
                    <i class="fas fa-map-marker-alt text-warning"></i> Portugal
                </p>
            </div>
        </div>
        <hr class="border-secondary mt-3">
        <p class="text-center mb-0" style="color:#bbbbbb;font-size:0.85rem;">
            &copy; <?= date('Y') ?> ForgeEvents — Desenvolvido por Jorge Ferreira
        </p>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- meu JS personalizado -->
<script src="<?= isset($isAdmin) && $isAdmin ? '../' : '' ?>assets/js/main.js"></script>
</body>
</html>
