    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-wave">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 100" preserveAspectRatio="none">
                <path fill="currentColor" d="M0,40 C360,100 720,0 1080,60 C1260,90 1380,50 1440,40 L1440,100 L0,100 Z"></path>
            </svg>
        </div>
        <div class="container">
            <div class="footer-grid">
                <!-- À propos -->
                <div class="footer-section">
                    <div class="footer-brand">
                        <span class="brand-icon">🍽️</span>
                        <span class="brand-text">Holy<span class="brand-accent">Saveur</span></span>
                    </div>
                    <p class="footer-desc">Savourez l'excellence avec nos plats préparés avec passion. Commandez en ligne et faites-vous livrer rapidement.</p>
                    <div class="footer-socials">
                        <a href="#" class="social-link" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link" title="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Liens rapides -->
                <div class="footer-section">
                    <h4 class="footer-title">Liens rapides</h4>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/"><i class="fas fa-chevron-right"></i> Accueil</a></li>
                        <li><a href="<?= BASE_URL ?>/menu.php"><i class="fas fa-chevron-right"></i> Notre Menu</a></li>
                        <li><a href="<?= BASE_URL ?>/menu.php?category=1"><i class="fas fa-chevron-right"></i> Burgers</a></li>
                        <li><a href="<?= BASE_URL ?>/menu.php?category=2"><i class="fas fa-chevron-right"></i> Pizzas</a></li>
                        <li><a href="<?= BASE_URL ?>/menu.php?category=7"><i class="fas fa-chevron-right"></i> Plats Africains</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div class="footer-section">
                    <h4 class="footer-title">Contact</h4>
                    <ul class="footer-contact">
                        <li><i class="fas fa-map-marker-alt"></i> Cocody Riviera, Abidjan</li>
                        <li><i class="fas fa-phone"></i> +225 07 00 00 00 00</li>
                        <li><i class="fas fa-envelope"></i> contact@holysaveur.com</li>
                        <li><i class="fas fa-clock"></i> Lun - Dim : 10h - 23h</li>
                    </ul>
                </div>

                <!-- Newsletter -->
                <div class="footer-section">
                    <h4 class="footer-title">Newsletter</h4>
                    <p>Recevez nos offres exclusives et nouveautés.</p>
                    <form class="footer-newsletter" onsubmit="event.preventDefault(); showToast('Merci pour votre inscription !', 'success');">
                        <input type="email" placeholder="Votre email..." required>
                        <button type="submit"><i class="fas fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-bottom-content">
                    <p>&copy; <?= date('Y') ?> <strong>Holy Saveur</strong>. Tous droits réservés.</p>
                    <div class="footer-bottom-links">
                        <a href="#">Mentions légales</a>
                        <a href="#">Politique de confidentialité</a>
                        <a href="#">CGV</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top -->
    <button class="back-to-top" id="backToTop" title="Retour en haut">
        <i class="fas fa-chevron-up"></i>
    </button>

    <!-- JavaScript -->
    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
