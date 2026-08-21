    <!-- Footer -->
    <footer class="footer mt-auto py-4 bg-dark text-light">
        <div class="container">
            <div class="row">
                <!-- About Section -->
                <div class="col-md-4 mb-3">
                    <h5 class="text-warning">
                        <i class="fas fa-users"></i> YAAF-Prep
                    </h5>
                    <p class="text-muted">
                        Youth Advocacy & Activism Forum Preparation Platform. 
                        Empowering young leaders through training, resources, and community.
                    </p>
                    <div class="social-icons">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-linkedin fa-lg"></i></a>
                        <a href="#" class="text-light"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-md-2 mb-3">
                    <h5 class="text-warning">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>about.php" class="text-muted text-decoration-none">About Us</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>resources.php" class="text-muted text-decoration-none">Resources</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>forum.php" class="text-muted text-decoration-none">Forum</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>training.php" class="text-muted text-decoration-none">Training</a></li>
                    </ul>
                </div>
                
                <!-- Legal Links -->
                <div class="col-md-2 mb-3">
                    <h5 class="text-warning">Legal</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>terms.php" class="text-muted text-decoration-none">Terms of Service</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>cookies.php" class="text-muted text-decoration-none">Cookie Policy</a></li>
                        <li><a href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>contact.php" class="text-muted text-decoration-none">Contact Us</a></li>
                    </ul>
                </div>
                
                <!-- Contact Info -->
                <div class="col-md-4 mb-3">
                    <h5 class="text-warning">Contact Info</h5>
                    <ul class="list-unstyled text-muted">
                        <li class="mb-2">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            123 Youth Street, Advocacy City, AC 12345
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-phone me-2"></i>
                            +1 (555) 123-4567
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2"></i>
                            info@yaafprep.org
                        </li>
                        <li>
                            <i class="fas fa-clock me-2"></i>
                            Mon-Fri: 9:00 AM - 6:00 PM
                        </li>
                    </ul>
                    <!-- Newsletter Signup -->
                    <form class="mt-3">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Email for updates">
                            <button class="btn btn-warning" type="button">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <hr class="bg-secondary">
            
            <!-- Copyright -->
            <div class="row">
                <div class="col-md-6">
                    <p class="text-muted mb-0">
                        &copy; <?php echo date('Y'); ?> YAAF-Prep. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted mb-0">
                        Made with <i class="fas fa-heart text-danger"></i> for youth empowerment
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button id="backToTop" class="btn btn-primary btn-lg rounded-circle" title="Back to top">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>js/main.js"></script>
    
    <?php if(isset($customJS)): ?>
        <script src="<?php echo $customJS; ?>"></script>
    <?php endif; ?>
    
    <!-- Session Messages Display -->
    <?php if(isset($_SESSION['message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show position-fixed bottom-0 end-0 m-3" 
         role="alert" style="z-index: 1050; max-width: 400px;">
        <?php echo $_SESSION['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php 
        // Clear the message after displaying
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    endif; ?>
    
    <!-- Page Specific Scripts -->
    <?php if(isset($pageScripts)) echo $pageScripts; ?>
    
</body>
</html>