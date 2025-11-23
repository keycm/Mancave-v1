<?php
session_start();
include 'config.php';

// --- LOGIN LOGIC (For Modal) ---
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
            $_SESSION['error_message'] = "Account not activated. Check email.";
            header("Location: verify_otp.php");
            exit();
        }
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            header("Location: collection.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid password!";
        }
    } else {
        $_SESSION['error_message'] = "User not found!";
    }
    if(isset($_SESSION['error_message'])) header("Location: collection.php?login=1");
    exit();
} 

// --- PAGINATION & DATA FETCHING ---
$loggedIn = isset($_SESSION['username']);
$limit = 9; // Artworks per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total artworks
$count_sql = "SELECT COUNT(*) FROM artworks";
$total_result = mysqli_query($conn, $count_sql);
$total_rows = mysqli_fetch_array($total_result)[0];
$total_pages = ceil($total_rows / $limit);

// Fetch Artworks for current page
$artworks = [];
$sql_art = "SELECT * FROM artworks ORDER BY status ASC, id DESC LIMIT $limit OFFSET $offset";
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
    <title>The Collection | ManCave Gallery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* =========================================
           1. GLOBAL RESET & VARIABLES
           ========================================= */
        :root {
            /* Color Palette */
            --primary: #2c2c2c;       /* Soft Black/Charcoal */
            --secondary: #666666;     /* Neutral Grey */
            --accent: #cd853f;        /* Warm Bronze/Gold */
            --accent-hover: #b07236;  
            --brand-red: #ff4d4d;     /* Bright Red for Logo */
            
            /* Backgrounds */
            --bg-light: #f8f5f2;      /* Warm Off-White */
            --bg-dark: #222222;       
            --white: #ffffff;
            
            /* Borders & Shadows */
            --border-color: #e0e0e0;
            --shadow-soft: 0 5px 20px rgba(0,0,0,0.05);
            --shadow-hover: 0 15px 40px rgba(0,0,0,0.1);
            --radius: 12px;
            
            /* Fonts */
            --font-main: 'Nunito Sans', sans-serif;       
            --font-head: 'Playfair Display', serif; 
            --font-script: 'Pacifico', cursive;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-main);
            color: var(--secondary);
            background-color: var(--white);
            line-height: 1.6;
            font-size: 0.95rem;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5 {
            font-family: var(--font-head);
            color: var(--primary);
            margin-bottom: 1rem;
            line-height: 1.3;
        }

        a { text-decoration: none; color: inherit; transition: all 0.3s ease; }
        img { max-width: 100%; display: block; object-fit: cover; }
        ul { list-style: none; }

        /* =========================================
           2. UTILITIES
           ========================================= */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .section-padding { padding: 80px 0; }
        .text-center { text-align: center; }
        .bg-light { background-color: var(--bg-light); }
        .bg-dark { background-color: var(--bg-dark); color: var(--white); }
        .bg-white { background-color: var(--white); }
        .text-white { color: var(--white); }
        .text-accent { color: var(--accent); }
        .mb-4 { margin-bottom: 1.5rem; }
        .mb-5 { margin-bottom: 3rem; }

        /* =========================================
           3. NAVBAR (Base Styles)
           ========================================= */
        .navbar {
            position: fixed; top: 0; width: 100%;
            /* Collection Page has Solid Background */
            background: rgba(255, 255, 255, 0.98);
            padding: 15px 0;
            z-index: 1000; 
            transition: all 0.4s ease-in-out;
            border-bottom: 1px solid var(--border-color);
            box-shadow: var(--shadow-soft);
        }

        .nav-container { display: flex; justify-content: space-between; align-items: center; }

        /* LOGO */
        .logo {
            text-decoration: none;
            display: flex;
            flex-direction: row; 
            gap: 8px;
            align-items: baseline;
            line-height: 1;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            white-space: nowrap;
        }
        .logo:hover { transform: scale(1.02); }

        /* Force dark colors on this page since navbar is white */
        .logo-top {
            font-family: var(--font-head); font-size: 1rem; font-weight: 700; 
            color: var(--primary); letter-spacing: 1px; margin-bottom: 0;
        }

        .logo-main {
            font-family: var(--font-script); font-size: 1.8rem; font-weight: 400; 
            transform: rotate(-2deg); text-shadow: none;
            margin: 0; padding: 0; 
        }
        .logo-red { color: var(--brand-red); }
        .logo-text { color: var(--primary); }

        .logo-bottom {
            font-family: var(--font-main); font-size: 0.85rem; font-weight: 800; 
            color: var(--primary); letter-spacing: 2px; text-transform: uppercase;
            margin: 0;
        }

        /* NAVIGATION LINKS */
        .nav-links { display: flex; gap: 30px; }
        .nav-links a { 
            font-weight: 700; color: var(--primary); font-size: 1rem; 
            position: relative; transition: color 0.3s;
        }
        .nav-links a::after {
            content: ''; position: absolute; width: 0; height: 2px; bottom: -4px; left: 0;
            background-color: var(--accent); transition: 0.3s;
        }
        .nav-links a:hover::after { width: 100%; }
        .nav-links a:hover { color: var(--accent); }
        .nav-links a.active { color: var(--accent); }

        /* BUTTONS */
        .btn-nav {
            background: var(--primary); color: var(--white);
            padding: 10px 25px; border-radius: 50px; border: none; cursor: pointer;
            font-weight: 700; margin-left: 15px; font-size: 0.9rem; transition: 0.3s;
        }
        .btn-nav:hover { background: var(--accent); }

        .btn-nav-outline {
            background: transparent; color: var(--primary); border: 2px solid var(--primary);
            padding: 8px 20px; border-radius: 50px; font-weight: 700; cursor: pointer;
            font-size: 0.9rem; transition: 0.3s;
        }
        .btn-nav-outline:hover { background: var(--primary); color: var(--white); }

        /* USER DROPDOWN */
        .user-dropdown { position: relative; cursor: pointer; font-weight: 700; color: var(--primary); font-size: 1rem; transition: color 0.3s; }
        .dropdown-content {
            display: none; position: absolute; right: 0; top: 150%;
            background: var(--white); box-shadow: var(--shadow-soft);
            border-radius: 8px; padding: 10px 0; min-width: 160px; z-index: 1001;
        }
        .user-dropdown:hover .dropdown-content { display: block; }
        .dropdown-content a { display: block; padding: 10px 20px; color: var(--primary); font-size: 0.9rem; text-decoration: none; }
        .dropdown-content a:hover { background: var(--bg-light); color: var(--accent); }

        .mobile-menu-icon { display: none; font-size: 1.8rem; cursor: pointer; color: var(--primary); }

        /* =========================================
           4. COLLECTION PAGE HEADER
           ========================================= */
        .collection-header {
            background-color: var(--bg-dark);
            background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1513364776144-60967b0f800f?q=80&w=1920');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 180px 0 80px; /* Padding for fixed navbar */
            text-align: center;
            margin-bottom: 60px;
        }
        
        .collection-header h1 {
            font-size: 4rem;
            color: var(--white);
            margin-bottom: 20px;
            font-family: var(--font-head);
        }
        
        .collection-header p {
            font-size: 1.2rem;
            color: rgba(255,255,255,0.8);
            max-width: 600px;
            margin: 0 auto;
        }

        /* =========================================
           5. GALLERY GRID
           ========================================= */
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 40px; }

        .art-card {
            background: var(--white); 
            border-radius: var(--radius); 
            overflow: hidden;
            box-shadow: var(--shadow-soft); 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid #000000; /* Black Frame */
        }

        .art-card:hover { 
            transform: translateY(-10px); 
            box-shadow: var(--shadow-hover);
            border-color: var(--accent); 
        }

        .art-image-wrapper { position: relative; height: 400px; overflow: hidden; }
        .art-image-wrapper img { width: 100%; height: 100%; transition: 0.5s; object-fit: cover; }
        .art-card:hover img { transform: scale(1.1); }

        .badge {
            position: absolute; top: 15px; left: 15px; padding: 8px 16px;
            border-radius: 30px; font-size: 0.8rem; font-weight: 800; 
            text-transform: uppercase; color: var(--white); z-index: 2;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .available { background: #27ae60; }
        .reserved { background: #f39c12; }
        .sold { background: #c0392b; }

        .art-hover {
            position: absolute; inset: 0; background: rgba(0,0,0,0.6);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; transition: 0.3s;
        }
        .art-card:hover .art-hover { opacity: 1; }

        .btn-reserve {
            background: var(--white); color: var(--primary); padding: 14px 35px;
            border-radius: 50px; border: none; font-weight: 800; cursor: pointer;
            transform: translateY(20px); transition: 0.3s;
        }
        .art-card:hover .btn-reserve { transform: translateY(0); }
        .btn-reserve:hover { background: var(--accent); color: var(--white); }

        .btn-disabled {
            background: rgba(255,255,255,0.8); padding: 14px 35px; border-radius: 50px;
            border: none; cursor: not-allowed; color: #888; font-weight: 800;
        }

        .art-content { padding: 30px; }
        .art-content h3 { font-size: 1.5rem; margin-bottom: 5px; }
        .artist-name { font-size: 1rem; color: #888; font-style: italic; margin-bottom: 15px; }
        .art-footer { 
            margin-top: 10px; padding-top: 15px; border-top: 1px solid #eee;
            font-weight: 800; color: var(--accent); font-size: 1.25rem; 
        }

        /* =========================================
           6. PAGINATION
           ========================================= */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 80px;
        }

        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border: 2px solid var(--border-color);
            border-radius: 50%;
            color: var(--primary);
            font-weight: 700;
            transition: 0.3s;
        }

        .page-link:hover, .page-link.active {
            background: var(--accent);
            border-color: var(--accent);
            color: var(--white);
            transform: translateY(-3px);
            box-shadow: var(--shadow-soft);
        }
        
        .page-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
            background: #f9f9f9;
        }
        
        .page-btn-text {
            width: auto;
            padding: 0 25px;
            border-radius: 30px;
        }

        /* =========================================
           7. FOOTER
           ========================================= */
        footer { background: #1a1a1a; color: #bbb; padding: 80px 0 30px; font-size: 1rem; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about h3 { color: var(--white); margin-bottom: 20px; font-family: var(--font-head); font-size: 1.6rem; }
        .footer-about p { line-height: 1.7; margin-bottom: 20px; max-width: 300px; }
        .socials a { display: inline-flex; width: 45px; height: 45px; background: #333; color: var(--white); align-items: center; justify-content: center; border-radius: 50%; margin-right: 10px; font-size: 1.1rem; transition: 0.3s; }
        .socials a:hover { background: var(--accent); transform: translateY(-5px); }
        .footer-links h4, .footer-contact h4 { color: var(--white); margin-bottom: 20px; font-size: 1.1rem; }
        .footer-links ul li { margin-bottom: 15px; }
        .footer-links a:hover { color: var(--accent); padding-left: 5px; }
        .footer-contact p { margin-bottom: 15px; display: flex; gap: 15px; align-items: flex-start; }
        .footer-contact i { color: var(--accent); margin-top: 5px; }
        .footer-bottom { border-top: 1px solid #333; padding-top: 30px; text-align: center; font-size: 0.9rem; }

        /* =========================================
           8. MODALS
           ========================================= */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.7); backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000;
        }
        .modal-overlay.active { opacity: 1; visibility: visible; }

        .modal-card {
            background: var(--white); padding: 50px; border-radius: 20px;
            width: 500px; max-width: 90%; position: relative;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3); transform: translateY(20px); transition: 0.3s;
        }
        .modal-overlay.active .modal-card { transform: translateY(0); }

        .modal-close {
            position: absolute; top: 20px; right: 20px; background: none;
            border: none; font-size: 2rem; cursor: pointer; color: #888; transition: 0.3s;
        }
        .modal-close:hover { color: var(--primary); transform: rotate(90deg); }

        .modal-card.small { text-align: center; }
        .modal-card h3 { font-size: 1.8rem; margin-bottom: 10px; }
        .modal-card p { color: var(--secondary); margin-bottom: 25px; font-size: 1rem; }

        .form-group { margin-bottom: 25px; text-align: left; }
        .form-group label { display: block; margin-bottom: 10px; font-weight: 700; font-size: 0.95rem; color: var(--primary); }
        .form-group input, .form-group textarea {
            width: 100%; padding: 15px 18px; border: 2px solid var(--border-color);
            border-radius: 10px; font-family: var(--font-main); font-size: 1.05rem; transition: 0.3s;
        }
        .form-group input:focus { border-color: var(--accent); outline: none; box-shadow: 0 0 0 4px rgba(205, 133, 63, 0.1); }

        .btn-full {
            width: 100%; background: var(--primary); color: var(--white);
            padding: 16px; border-radius: 10px; border: none; font-weight: 800;
            cursor: pointer; font-size: 1.1rem; transition: 0.3s;
        }
        .btn-full:hover { background: var(--accent); transform: translateY(-2px); }
        .modal-footer-link { text-align: center; margin-top: 15px; font-size: 0.95rem; }
        .modal-footer-link a { color: var(--accent); font-weight: 700; }
        .alert-error { background: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.95rem; font-weight: 600; }
        .readonly { background: #f4f4f4; color: #777; cursor: default; }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .collection-header h1 { font-size: 3rem; }
            .grid-3 { grid-template-columns: repeat(2, 1fr); }
            .footer-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .navbar { padding: 10px 0; }
            .nav-links { display: none; } 
            .mobile-menu-icon { display: block; color: var(--primary); font-size: 1.8rem; }
            
            .collection-header { padding: 150px 0 60px; }
            .collection-header h1 { font-size: 2.5rem; }
            
            .btn-primary, .btn-outline { width: 100%; text-align: center; }
            .grid-3 { grid-template-columns: 1fr; }
            .footer-grid { grid-template-columns: 1fr; }
            .modal-card { width: 95%; padding: 30px; }
        }
    </style>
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
                <li><a href="index.php#home">Home</a></li>
                <li><a href="collection.php" class="active">Collection</a></li>
                <li><a href="index.php#artists">Artists</a></li>
                <li><a href="index.php#services">Services</a></li>
                <li><a href="index.php#contact">Visit</a></li>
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
            <div class="mobile-menu-icon" style="color: var(--primary);"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <header class="collection-header">
        <div class="container" data-aos="fade-up">
            <h1>The Complete Collection</h1>
            <p>Explore our full inventory of contemporary masterpieces. Filter by artist or availability to find your perfect piece.</p>
        </div>
    </header>

    <section class="section-padding">
        <div class="container">
            
            <div class="grid-3 gallery-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center" style="grid-column: 1/-1; padding: 50px;">
                        <h3>No artworks found.</h3>
                        <p>Please check back later for new additions.</p>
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

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>" class="page-link page-btn-text">&laquo; Prev</a>
                <?php else: ?>
                    <span class="page-link page-btn-text disabled">&laquo; Prev</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>" class="page-link page-btn-text">Next &raquo;</a>
                <?php else: ?>
                    <span class="page-link page-btn-text disabled">Next &raquo;</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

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
                        <li><a href="index.php">Home</a></li>
                        <li><a href="collection.php">Collection</a></li>
                        <li><a href="index.php#about">About</a></li>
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
            <form action="collection.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifier" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-full">Log In</button>
                <div class="modal-footer-link">
                    Don't have an account? <a href="index.php?signup=1">Sign Up</a>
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

        // Modal Logic
        const loginModal = document.getElementById('loginModal');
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
            closeModal(); loginModal.classList.add('active');
        });
        document.getElementById('openSignupBtn')?.addEventListener('click', () => {
            window.location.href = "index.php?signup=1";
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

        <?php if(isset($_GET['login'])): ?> loginModal.classList.add('active'); <?php endif; ?>

        // Navbar Scroll Logic
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });
    </script>
</body>
</html>