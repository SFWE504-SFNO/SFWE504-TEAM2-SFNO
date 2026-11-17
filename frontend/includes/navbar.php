<nav class="navbar">

    <button
        class="menu-toggle"
        onclick="toggleSidebar()">

        <i class="fa-solid fa-bars"></i>

    </button>

    <div class="navbar-title">

        Smart Farm Network Observatory

    </div>

    <div class="navbar-user">

        <?=
        $_SESSION['user']['first_name']
        ?? 'Guest'
        ?>

    </div>

</nav>
