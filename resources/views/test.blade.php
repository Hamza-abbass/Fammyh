<!DOCTYPE html>
<html>
<head>
    <title>Test Page</title>
</head>
<body>
    <h1>{{ $message }}</h1>
    <p>Activities Count: {{ $activities_count }}</p>
    <p>Filters: {{ json_encode($filters) }}</p>
    <p>Route: business-activities.index</p>
    <p>Controller: BusinessActivityController@index</p>
</body>
</html>
