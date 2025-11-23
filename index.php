<?php
session_start();
include 'config.php';
// Ensure reset_mailer.php is correctly linked
require_once __DIR__ . '/reset_mailer.php'; 

// --- 1. LOGIN LOGIC ---
if (isset($_POST['login'])) {     
    $identifier = $_POST['identifier'];     
    $password = $_POST['password'];      
    $sql = "SELECT * FROM users WHERE username=? OR email=? LIMIT 1";     
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);     
    if ($result && mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        if (!empty($row['account_activation_hash'])) {
            $_SESSION['error_message'] = "Account not activated. Check your email for OTP.";
            $_SESSION['otp_email'] = $row['email'];
            header("Location: verify_otp.php");
            exit();
        }
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            header("Location: " . ($row['role'] == 'admin' ? 'admin.php' : 'index.php'));
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid password!";
        }
    } else {
        $_SESSION['error_message'] = "User not found!";
    }
    if(isset($_SESSION['error_message'])) {
        header("Location: index.php?login=1");
        exit();
    }
} 

// --- 2. SIGNUP LOGIC (Handles Modal Submission) ---
if (isset($_POST['sign'])) {
    $name = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
  
    if (empty($name) || empty($email) || empty($password)) {
        $_SESSION['error_message'] = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Valid email is required!";
    } elseif (strlen($password) < 8) {
        $_SESSION['error_message'] = "Password must be at least 8 characters!";
    } elseif ($password !== $confirm_password) {
        $_SESSION['error_message'] = "Passwords do not match!";
    } else {
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
  
        if ($stmt->num_rows > 0) {
            $_SESSION['error_message'] = "Email already registered!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $otp = random_int(100000, 999999);
            $otp_expiry = date("Y-m-d H:i:s", time() + 60 * 10); 
  
            $sql = "INSERT INTO users (username, email, password, account_activation_hash, reset_token_expires_at) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("sssss", $name, $email, $password_hash, $otp, $otp_expiry);
                if ($stmt->execute()) {
                    // Send OTP Email
                    $mail->setFrom("noreply@example.com", "ManCave Gallery");
                    $mail->addAddress($email);
                    $mail->Subject = "Account Activation OTP";
                    $mail->isHTML(true);
                    $mail->Body = "<h3>Welcome to ManCave!</h3><p>Your activation code is: <b>$otp</b></p>";
                    
                    try {
                        $mail->send();
                        $_SESSION['otp_email'] = $email;
                        $_SESSION['success_message'] = "Registration successful! Check email for OTP.";
                        header("Location: verify_otp.php"); 
                        exit;
                    } catch (Exception $e) {
                        $_SESSION['error_message'] = "Mailer Error: " . $mail->ErrorInfo;
                    }
                } else {
                    $_SESSION['error_message'] = "Database Error.";
                }
            }
        }
    }
    if(isset($_SESSION['error_message'])) {
        header("Location: index.php?signup=1");
        exit();
    }
}

// --- DATA FETCHING ---
$loggedIn = isset($_SESSION['username']);
$artworks = [];
$sql_art = "SELECT * FROM artworks ORDER BY status ASC, id DESC LIMIT 6";
$res_art = mysqli_query($conn, $sql_art);
if ($res_art) {
    while ($row = mysqli_fetch_assoc($res_art)) {
        $artworks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ManCave Art Gallery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body>

    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-top">THE</span>
                <span class="logo-main">
                    <span class="logo-red">M</span><span class="logo-text">an</span><span class="logo-red">C</span><span class="logo-text">ave</span>
                </span>
                <span class="logo-bottom">GALLERY</span>
            </a>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#gallery">Collection</a></li>
                <li><a href="#artists">Artists</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#contact">Visit</a></li>
            </ul>
            <div class="nav-actions">
                <?php if ($loggedIn): ?>
                    <div class="user-dropdown">
                        <span class="user-greeting"><i class="far fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <div class="dropdown-content">
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="admin.php"><i class="fas fa-cog"></i> Dashboard</a>
                            <?php endif; ?>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <button id="openSignupBtn" class="btn-nav-outline">Sign Up</button>
                    <button id="openLoginBtn" class="btn-nav">Sign In</button>
                <?php endif; ?>
            </div>
            <div class="mobile-menu-icon"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <header id="home" class="hero">
        <div class="hero-slider">
            <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1531502774286-5e4961124f3b?q=80&w=1920&auto=format&fit=crop');"></div>
            <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?q=80&w=1920&auto=format&fit=crop');"></div>
            <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1545989253-02cc26577d8d?q=80&w=1920&auto=format&fit=crop');"></div>
            <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1518998053901-5348d3969105?q=80&w=1920&auto=format&fit=crop');"></div>
        </div>
        
        <div class="hero-overlay"></div>
        
        <div class="container hero-content text-center" data-aos="fade-up">
            <p class="hero-subtitle">Welcome to the Sanctuary</p>
            <h1>Art That Tells Your Story</h1>
            <p class="hero-description">Explore a curated collection of contemporary masterpieces designed to inspire, provoke, and transform your space.</p>
            <div class="hero-btns">
                <a href="#gallery" class="btn-primary">Browse Collection</a>
                <a href="#about" class="btn-outline">Our Story</a>
            </div>
        </div>
    </header>

    <section id="about" class="section-padding bg-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-6" data-aos="fade-right">
                    <div class="image-stack">
                        <img src="https://images.unsplash.com/photo-1582555172866-f73bb12a2ab3?q=80&w=600&auto=format&fit=crop" class="img-back" alt="Gallery Art">
                        <img src="https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?q=80&w=600&auto=format&fit=crop" class="img-front" alt="Gallery Interior">
                    </div>
                </div>
                <div class="col-6 content-padding" data-aos="fade-left">
                    <h4 class="section-tag">About Us</h4>
                    <h2 class="section-title">A Space for Connection</h2>
                    <p class="section-text">
                        ManCave Gallery isn't just about hanging pictures on a wall. It's about the conversation that happens in front of them. 
                        Since 2010, we have been bridging the gap between visionary artists and passionate collectors.
                    </p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Curated by Experts</li>
                        <li><i class="fas fa-check"></i> Authenticity Guaranteed</li>
                        <li><i class="fas fa-check"></i> Exclusive Private Viewings</li>
                    </ul>
                    <a href="#contact" class="link-arrow">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    <section id="artists" class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h4 class="section-tag">The Creators</h4>
                <h2 class="section-title">Meet Our Artists</h2>
            </div>
            <div class="grid-3">
                <div class="artist-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Elena Vance</h3>
                    <p>Abstract Expressionism</p>
                </div>
                <div class="artist-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Marco Rossi</h3>
                    <p>Modern Sculpture</p>
                </div>
                <div class="artist-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1580489944761-15a19d654956?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Sarah Jenkins</h3>
                    <p>Contemporary Realism</p>
                </div>
            </div>
        </div>
    </section>

    <section id="gallery" class="section-padding">
        <div class="container">
            <div class="flex-header">
                <div>
                    <h4 class="section-tag">Inventory</h4>
                    <h2 class="section-title">Latest Arrivals</h2>
                </div>
                <a href="collection.php" class="btn-outline-dark">View All Works</a>
            </div>

            <div class="grid-3 gallery-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center">
                        <p>No artworks found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($artworks as $art): 
                        $isAvailable = ($art['status'] === 'Available');
                        $statusClass = strtolower($art['status']);
                        $imgSrc = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'https://images.unsplash.com/photo-1578301978693-85fa9c0320b9?q=80&w=600&auto=format&fit=crop';
                    ?>
                    <div class="art-card" data-aos="fade-up">
                        <div class="art-image-wrapper">
                            <span class="badge <?php echo $statusClass; ?>"><?php echo $art['status']; ?></span>
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($art['title']); ?>">
                            <div class="art-hover">
                                <?php if($isAvailable): ?>
                                    <button onclick="openReserveModal(<?php echo $art['id']; ?>, '<?php echo addslashes($art['title']); ?>')" class="btn-reserve">Reserve</button>
                                <?php else: ?>
                                    <button class="btn-disabled">Unavailable</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="art-content">
                            <h3><?php echo htmlspecialchars($art['title']); ?></h3>
                            <p class="artist-name">by <?php echo htmlspecialchars($art['artist']); ?></p>
                            <div class="art-footer">
                                <span class="price">₱<?php echo number_format($art['price'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="services" class="section-padding bg-dark text-white">
        <div class="container">
            <div class="text-center mb-5">
                <h4 class="section-tag text-accent">What We Offer</h4>
                <h2 class="section-title text-white">Gallery Services</h2>
            </div>
            <div class="grid-3">
                <div class="service-item" data-aos="zoom-in">
                    <i class="fas fa-gem"></i>
                    <h3>Art Appraisal</h3>
                    <p>Professional valuation services for insurance and sales.</p>
                </div>
                <div class="service-item" data-aos="zoom-in" data-aos-delay="100">
                    <i class="fas fa-crop-alt"></i>
                    <h3>Custom Framing</h3>
                    <p>Museum-quality framing to protect and enhance your art.</p>
                </div>
                <div class="service-item" data-aos="zoom-in" data-aos-delay="200">
                    <i class="fas fa-truck-loading"></i>
                    <h3>Installation</h3>
                    <p>White-glove delivery and professional hanging services.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="events" class="section-padding bg-light">
        <div class="container">
            <div class="events-wrapper">
                <div class="events-content" data-aos="fade-right">
                    <h4 class="section-tag">Community</h4>
                    <h2 class="section-title">Upcoming Events</h2>
                    <p class="section-text">Join us for artist talks, exhibition openings, and workshops. Experience art in a social setting.</p>
                    
                    <div class="event-list">
                        <div class="event-card-row">
                            <div class="date-box">
                                <span class="day">15</span>
                                <span class="month">OCT</span>
                            </div>
                            <div class="event-info">
                                <h4>Modern Abstract Night</h4>
                                <p><i class="far fa-clock"></i> 6:00 PM - 9:00 PM</p>
                                <span class="location">Main Gallery Hall</span>
                            </div>
                        </div>

                        <div class="event-card-row">
                            <div class="date-box">
                                <span class="day">02</span>
                                <span class="month">NOV</span>
                            </div>
                            <div class="event-info">
                                <h4>Collector's Workshop</h4>
                                <p><i class="far fa-clock"></i> 2:00 PM - 4:00 PM</p>
                                <span class="location">Workshop Room B</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="events-image" data-aos="fade-left">
                    <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?q=80&w=1000&auto=format&fit=crop" alt="Art Event Crowd">
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding">
        <div class="container text-center">
            <h4 class="section-tag">Testimonials</h4>
            <h2 class="section-title mb-5">Client Stories</h2>
            <div class="testimonial-box">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p class="testimonial-text">"The team at ManCave helped me find the perfect centerpiece for my office. Their knowledge and service are unmatched. Highly recommended!"</p>
                <div class="testimonial-author">
                    <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Client">
                    <div>
                        <h5>James Anderson</h5>
                        <span>Collector</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="newsletter">
        <div class="container text-center">
            <h2>Join Our Art Circle</h2>
            <p>Subscribe for exclusive previews and invitations.</p>
            <form class="newsletter-form">
                <input type="email" placeholder="Your email address">
                <button type="button">Subscribe</button>
            </form>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3>ManCave Gallery</h3>
                    <p>Where passion meets preservation. Located in Pampanga.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="#gallery">Collection</a></li>
                        <li><a href="#artists">Artists</a></li>
                        <li><a href="#about">About</a></li>
                        <li><a href="login.php">Admin</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> info@mancave.gallery</p>
                    <p><i class="fas fa-phone"></i> +63 912 345 6789</p>
                    <p><i class="fas fa-map-marker-alt"></i> Porac, Pampanga</p>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2025 Man Cave Art Gallery. All Rights Reserved.
            </div>
        </div>
    </footer>

    <div class="modal-overlay" id="loginModal">
        <div class="modal-card small">
            <button class="modal-close">&times;</button>
            <h3>Member Login</h3>
            <p>Please log in to reserve artworks.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['login'])): ?>
                <div class="alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="index.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifier" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-full">Log In</button>
                <div class="modal-footer-link">
                    Don't have an account? <a href="#" id="switchRegister">Sign Up</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="signupModal">
        <div class="modal-card small">
            <button class="modal-close">&times;</button>
            <h3>Create Account</h3>
            <p>Join our community of art lovers.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['signup'])): ?>
                <div class="alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="index.php" method="POST">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password (Min 8 chars)" required>
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                </div>
                <button type="submit" name="sign" class="btn-full">Sign Up</button>
                <div class="modal-footer-link">
                    Already a member? <a href="#" id="switchLogin">Log In</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="reserveModal">
        <div class="modal-card">
            <button class="modal-close">&times;</button>
            <h3>Reserve Artwork</h3>
            <p>We will hold this piece for 48 hours.</p>
            <form action="submit_reservation.php" method="POST">
                <input type="hidden" id="res_art_id" name="artwork_id">
                <div class="form-group">
                    <label>Selected Artwork</label>
                    <input type="text" id="res_art_title" name="artwork_title" readonly class="readonly">
                </div>
                <div class="form-group">
                    <label>Preferred Viewing Date</label>
                    <input type="date" name="preferred_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="remarks" rows="3" placeholder="Any specific requests?"></textarea>
                </div>
                <button type="submit" name="submit_reservation" class="btn-full">Confirm Reservation</button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, offset: 50 });

        // Modal Functions
        const loginModal = document.getElementById('loginModal');
        const signupModal = document.getElementById('signupModal');
        const reserveModal = document.getElementById('reserveModal');
        const closeBtns = document.querySelectorAll('.modal-close');

        function closeModal() {
            document.querySelectorAll('.modal-overlay').forEach(el => el.classList.remove('active'));
        }

        closeBtns.forEach(btn => btn.addEventListener('click', closeModal));
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) closeModal();
        });

        document.getElementById('openLoginBtn')?.addEventListener('click', () => {
            closeModal();
            loginModal.classList.add('active');
        });

        document.getElementById('openSignupBtn')?.addEventListener('click', () => {
            closeModal();
            signupModal.classList.add('active');
        });

        document.getElementById('switchRegister')?.addEventListener('click', (e) => {
            e.preventDefault();
            closeModal();
            signupModal.classList.add('active');
        });

        document.getElementById('switchLogin')?.addEventListener('click', (e) => {
            e.preventDefault();
            closeModal();
            loginModal.classList.add('active');
        });

        window.openReserveModal = function(id, title) {
            <?php if(!$loggedIn): ?>
                loginModal.classList.add('active');
                return;
            <?php endif; ?>
            document.getElementById('res_art_id').value = id;
            document.getElementById('res_art_title').value = title;
            reserveModal.classList.add('active');
        }

        <?php if(isset($_GET['login'])): ?>
            loginModal.classList.add('active');
        <?php endif; ?>
        <?php if(isset($_GET['signup'])): ?>
            signupModal.classList.add('active');
        <?php endif; ?>

        // Navbar Scroll
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });
    </script>
</body>
</html>