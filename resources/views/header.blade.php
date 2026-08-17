<!DOCTYPE html>
<html lang="en">

<head>

     <meta charset="UTF-8">

     <meta name="viewport" content="width=device-width, initial-scale=1.0">

     <meta name="csrf-token" content="{{ csrf_token() }}">

     <title>Restaurant AI Assistant</title>

     <link rel="stylesheet" href="{{ asset('css/chat.css') }}">

</head>

<body>

     @yield('body')

     <script src="{{ asset('js/app.js') }}"></script>

</body>

</html>