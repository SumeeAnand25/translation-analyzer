<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
HTML Translation Analyzer
</title>

<link
    rel="stylesheet"
    href="style.css"
>

<style>

.html-type {

    margin-bottom: 25px;

}

.html-type h3 {

    margin-bottom: 12px;

}

.html-type label {

    margin-right: 25px;

}

</style>

</head>


<body>


<div class="container">


<h1>
HTML Translation Analyzer
</h1>


<p class="subtitle">

Upload one or more HTML files to identify
and count translatable content.

</p>


<form
    action="analyze.php"
    method="POST"
    enctype="multipart/form-data"
>


<!-- =========================================================
     FILE UPLOAD
========================================================= -->

<div class="upload-box">

    <input
        type="file"
        name="html_files[]"
        accept=".html,.htm"
        multiple
        required
    >

    <p>
        You can select multiple HTML files.
    </p>

</div>


<!-- =========================================================
     HTML TYPE
========================================================= -->

<div class="html-type">

    <h3>
        HTML Type
    </h3>


    <label>

        <input
            type="radio"
            name="html_type"
            value="generic"
            checked
        >

        Generic HTML

    </label>


   <label>

        <input
            type="radio"
            name="html_type"
            value="notion"
        >

        Notion HTML Export

    </label>

</div>


<!-- =========================================================
     EXTRACTION OPTIONS
========================================================= -->

<div class="options">


    <label>

        <input
            type="checkbox"
            name="include_alt"
            checked
        >

        Include ALT text

    </label>


    <label>

        <input
            type="checkbox"
            name="include_title"
            checked
        >

        Include Title attributes

    </label>


    <label>

        <input
            type="checkbox"
            name="include_placeholder"
            checked
        >

        Include Placeholder text

    </label>


    <label>

        <input
            type="checkbox"
            name="include_aria"
            checked
        >

        Include ARIA labels

    </label>


</div>


<!-- =========================================================
     ANALYZE BUTTON
========================================================= -->

<button
    type="submit"
>

    Analyze HTML

</button>


</form>


</div>


</body>

</html>