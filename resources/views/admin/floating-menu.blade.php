<nav class="pc-sidebar floating-menu">
    <div class="navbar-wrapper">
        <div class="navbar-content">
            <ul class="pc-navbar">

                <li class="pc-item pc-caption">
                    <label>Quick Navigation</label>
                    <i class="ti ti-chart-donut-3"></i>
                </li>

                <li class="pc-item {{ request()->routeIs('ideas.*') ? 'active' : '' }}">
                    <a href="{{ route('ideas.index') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-bulb"></i></span>
                        <span class="pc-mtext">Ideas</span>
                    </a>
                </li>

                <li class="pc-item {{ request()->routeIs('tools.*') ? 'active' : '' }}">
                    <a href="{{ route('tools.index') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-tools"></i></span>
                        <span class="pc-mtext">Tools</span>
                    </a>
                </li>

                <li class="pc-item {{ request()->routeIs('screeners.*') ? 'active' : '' }}">
                    <a href="{{ route('screeners.index') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-filter"></i></span>
                        <span class="pc-mtext">Screeners</span>
                    </a>
                </li>

                <li class="pc-item {{ request()->routeIs('ai.*') ? 'active' : '' }}">
                    <a href="{{ route('ai.index') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-message-circle"></i></span>
                        <span class="pc-mtext">AI Assistant</span>
                    </a>
                </li>

                <li class="pc-item {{ request()->routeIs('advance.*') ? 'active' : '' }}">
                    <a href="{{ route('advance.index') }}" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-rocket"></i></span>
                        <span class="pc-mtext">Advance Tool</span>
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>
