<!doctype html>
<html lang="id">

<head>
    @include('partials.head')
    <title>Info Formasi CPNS | CalonASN.id</title>
</head>

<body>
    <div id="db-wrapper">
        @include('partials.navbar-student')

        <main id="page-content">
            @include('partials.dashboard-header')

            <section class="container-fluid p-4">
                @include('partials.formasi-content')
            </section>
        </main>
    </div>

    @include('partials.scripts')
</body>

</html>
