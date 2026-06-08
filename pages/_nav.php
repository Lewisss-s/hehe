<?php

$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="top-nav">
    <a href="dashboard.php" class="brand"> Grading System</a>

    <div class="nav-links">
        <a href="dashboard.php"  class="<?php echo $current == 'dashboard.php'  ? 'active' : ''; ?>">Subjects</a>
        <a href="students.php"   class="<?php echo $current == 'students.php'   ? 'active' : ''; ?>">Students</a>
        <?php if ($_SESSION['role'] == 'registrar'): ?>
        <a href="xml_tools.php"  class="<?php echo $current == 'xml_tools.php'  ? 'active' : ''; ?>">XML Tools</a>
        <?php endif; ?>
    </div>

    <div style="display:flex;align-items:center;gap:12px;">
        <span class="user-info">
             <?php echo htmlspecialchars($_SESSION['name']); ?>
            <span style="opacity:0.6;margin-left:4px;">(<?php echo ucfirst($_SESSION['role']); ?>)</span>
        </span>
        <a href="../index.php" class="btn btn-sm btn-danger"
           onclick="return confirm('Log out?')">Logout</a>
    </div>
</nav>
