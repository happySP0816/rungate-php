<nav class="navbar navbar-default">
    <div class="container">
        <!-- Brand and toggle get grouped for better mobile display -->
        <div class="navbar-header col-md-7">
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse"
                    data-target="#bs-example-navbar-collapse-1" aria-expanded="false">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand" href="../index.php" style="width: 100%">
                <img src="../images/Inspired-Logo.png" width="229" height="41" />
                <div class="logo" id="logo" style="text-align: right"><img src="../images/rungatelogo.png" width="214" height="48" /></div>
            </a>
        </div>
        <div class="collapse navbar-collapse col-md-5 pull-right" id="bs-example-navbar-collapse-1">
            <ul class="nav navbar-nav navbar-right">
                <li style="padding: 15px;">
                    <span style="color: #88898a; font-weight: bold; font-size: 16px;"><?php echo date('d / m / Y'); ?></span>
                    <span id="current_time" style="margin-left: 10px; color: #88898a; font-weight: bold;font-size: 16px;"><?php echo date('G:i:s A'); ?></span>

                </li>
                <li></li>
            </ul>
        </div>
    </div>
</nav>