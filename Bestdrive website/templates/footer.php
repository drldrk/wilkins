    </main>

    <!-- Footer -->
    <footer class="bg-dark text-light mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <!-- Brand Section -->
                <div class="col-lg-4 col-md-6">
                    <h5 class="mb-3">
                        <i class="bi bi-wrench-adjustable-circle" style="color: var(--bestdrive-primary);"></i>
                        <?php echo SITE_NAME; ?>
                    </h5>
                    <p class="mb-3">Your trusted source for quality auto parts and professional mechanic services. We're committed to keeping your vehicle running at its best.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-light social-icon" style="font-size: 1.5rem;"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-light social-icon" style="font-size: 1.5rem;"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-light social-icon" style="font-size: 1.5rem;"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-light social-icon" style="font-size: 1.5rem;"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="<?php echo url('shop.php'); ?>">Shop</a></li>
                        <li class="mb-2"><a href="<?php echo url('appointments.php'); ?>">Book Appointment</a></li>
                        <li class="mb-2"><a href="<?php echo url('account.php'); ?>">My Account</a></li>
                        <li class="mb-2"><a href="<?php echo url('cart.php'); ?>">Shopping Cart</a></li>
                        <?php if (Auth::isLoggedIn() && Auth::isAdmin()): ?>
                            <li class="mb-2"><a href="<?php echo url('admin/'); ?>">Admin Panel</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Services -->
                <div class="col-lg-2 col-md-6">
                    <h5>Services</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="<?php echo url('shop.php'); ?>">Auto Parts</a></li>
                        <li class="mb-2"><a href="<?php echo url('appointments.php'); ?>">Mechanic Service</a></li>
                        <li class="mb-2"><a href="<?php echo url('shop.php?category=1'); ?>">Engine Parts</a></li>
                        <li class="mb-2"><a href="<?php echo url('shop.php?category=2'); ?>">Brake System</a></li>
                        <li class="mb-2"><a href="<?php echo url('shop.php?category=3'); ?>">Suspension</a></li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div class="col-lg-4 col-md-6">
                    <h5>Contact Us</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="bi bi-envelope-fill" style="color: var(--bestdrive-primary); margin-right: 10px;"></i>
                            <a href="mailto:info@bestdrive.com">info@bestdrive.com</a>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-telephone-fill" style="color: var(--bestdrive-primary); margin-right: 10px;"></i>
                            <a href="tel:+15551234567">(555) 123-4567</a>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-geo-alt-fill" style="color: var(--bestdrive-primary); margin-right: 10px;"></i>
                            <span>123 Auto Care Drive<br>Mechanicsville, ST 12345</span>
                        </li>
                        <li class="mb-3">
                            <i class="bi bi-clock-fill" style="color: var(--bestdrive-primary); margin-right: 10px;"></i>
                            <span>Mon - Sat: 8:00 AM - 6:00 PM<br>Sunday: Closed</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="#" class="text-light me-3">Privacy Policy</a>
                    <a href="#" class="text-light me-3">Terms of Service</a>
                    <a href="#" class="text-light">Cookie Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery (for AJAX) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo url('assets/js/main.js'); ?>"></script>
    
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo h($js); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
