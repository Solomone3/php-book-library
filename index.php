<?php
session_start();

// books
$books = [
    [
        "id" => 1,
        "title" => "Clean Code",
        "author" => "Robert Martin",
        "genre" => "Technology",
        "year" => 2008,
        "pages" => 464
    ],
    [
        "id" => 2,
        "title" => "The Great Gatsby",
        "author" => "F Scott",
        "genre" => "Fiction",
        "year" => 1925,
        "pages" => 180
    ],
    [
        "id" => 3,
        "title" => "A Brief History of Time",
        "author" => "Stephen Hawking",
        "genre" => "Science",
        "year" => 1988,
        "pages" => 256
    ]
];

// genres
$genres = [
    "Fiction",
    "Non-Fiction",
    "Science",
    "History",
    "Biography",
    "Technology"
];

$errors = [];

$formData = [
    "title" => "",
    "author" => "",
    "genre" => "",
    "year" => "",
    "pages" => ""
];

$editMode = false;
$editId = null;

// edit
if (isset($_GET["edit_id"])) {

    $editId = (int) $_GET["edit_id"];

    foreach ($books as $book) {

        if ($book["id"] == $editId) {

            $formData = [
                "title" => $book["title"],
                "author" => $book["author"],
                "genre" => $book["genre"],
                "year" => $book["year"],
                "pages" => $book["pages"]
            ];

            $editMode = true;
            break;
        }
    }
}

// delete
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $deleteId = (int) $_POST["delete_id"];

    $books = array_filter($books, function ($book) use ($deleteId) {
        return $book["id"] != $deleteId;
    });

    $books = array_values($books);

    $_SESSION["success"] = "Book deleted successfully.";

    header("Location: index.php");
    exit;
}

// form submit
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["delete_id"])) {

    $formData["title"] = htmlspecialchars(trim($_POST["title"] ?? ""));
    $formData["author"] = htmlspecialchars(trim($_POST["author"] ?? ""));
    $formData["genre"] = htmlspecialchars(trim($_POST["genre"] ?? ""));
    $formData["year"] = htmlspecialchars(trim($_POST["year"] ?? ""));
    $formData["pages"] = htmlspecialchars(trim($_POST["pages"] ?? ""));

    // title
    if (empty($formData["title"])) {

        $errors["title"] = "Title is required.";

    } elseif (
        strlen($formData["title"]) < 3 ||
        strlen($formData["title"]) > 120
    ) {

        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    // author
    if (empty($formData["author"])) {

        $errors["author"] = "Author is required.";

    } else {

        $authorParts = explode(" ", $formData["author"]);

        if (count($authorParts) < 2) {

            $errors["author"] = "Author must contain first and last name.";
        }
    }

    // genre
    if (empty($formData["genre"])) {

        $errors["genre"] = "Genre is required.";

    } elseif (!in_array($formData["genre"], $genres)) {

        $errors["genre"] = "Invalid genre selected.";
    }

    // year
    $currentYear = (int) date("Y");

    if (empty($formData["year"])) {

        $errors["year"] = "Year is required.";

    } elseif (!filter_var($formData["year"], FILTER_VALIDATE_INT)) {

        $errors["year"] = "Year must be a valid integer.";

    } elseif (
        $formData["year"] < 1000 ||
        $formData["year"] > $currentYear
    ) {

        $errors["year"] = "Year must be between 1000 and $currentYear.";
    }

    // pages
    if (empty($formData["pages"])) {

        $errors["pages"] = "Pages field is required.";

    } elseif (!filter_var($formData["pages"], FILTER_VALIDATE_INT)) {

        $errors["pages"] = "Pages must be a valid integer.";

    } elseif ($formData["pages"] <= 0) {

        $errors["pages"] = "Pages must be greater than 0.";
    }

    // success
    if (empty($errors)) {

        $maxId = 0;

        foreach ($books as $book) {

            if ($book["id"] > $maxId) {
                $maxId = $book["id"];
            }
        }

        $newId = $maxId + 1;

        // update
        if (isset($_POST["edit_id"])) {

            $updateId = (int) $_POST["edit_id"];

            foreach ($books as &$book) {

                if ($book["id"] == $updateId) {

                    $book["title"] = $formData["title"];
                    $book["author"] = $formData["author"];
                    $book["genre"] = $formData["genre"];
                    $book["year"] = (int) $formData["year"];
                    $book["pages"] = (int) $formData["pages"];
                }
            }

            $_SESSION["success"] = "Book updated successfully.";

        } else {

            // add
            $books[] = [
                "id" => $newId,
                "title" => $formData["title"],
                "author" => $formData["author"],
                "genre" => $formData["genre"],
                "year" => (int) $formData["year"],
                "pages" => (int) $formData["pages"]
            ];

            $_SESSION["success"] = "Book added successfully.";
        }

        $formData = [
            "title" => "",
            "author" => "",
            "genre" => "",
            "year" => "",
            "pages" => ""
        ];

        // redirect
        header("Location: index.php");
        exit;
    }
}

// search
$search = htmlspecialchars(trim($_GET["search"] ?? ""));

if (!empty($search)) {

    $results = [];

    foreach ($books as $book) {

        if (
            stripos($book["title"], $search) !== false ||
            stripos($book["author"], $search) !== false
        ) {

            $results[] = $book;
        }
    }

    $books = $results;
}

// sort
$sort = $_GET["sort"] ?? "";

if (!empty($sort)) {

    usort($books, function ($a, $b) use ($sort) {

        return strcmp($a[$sort], $b[$sort]);
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PHP Book Library</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>

<div class="container py-5">

    <div class="row">

        <div class="col-md-4">

            <h2 class="mb-4">
                <?php echo $editMode ? "Update Book" : "Add New Book"; ?>
            </h2>

            <?php if (isset($_SESSION["success"])): ?>

                <div class="alert alert-success alert-dismissible fade show" role="alert">

                    <?php
                        echo htmlspecialchars($_SESSION["success"]);
                        unset($_SESSION["success"]);
                    ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger">
                    Please fix the errors below.
                </div>

            <?php endif; ?>

            <form method="POST">

                <?php if ($editMode): ?>
                    <input type="hidden" name="edit_id" value="<?php echo $editId; ?>">
                <?php endif; ?>

                <div class="mb-3">

                    <label class="form-label">Title</label>

                    <input
                        type="text"
                        name="title"
                        class="form-control <?php echo isset($errors["title"]) ? 'is-invalid' : ''; ?>"
                        value="<?php echo htmlspecialchars($formData["title"]); ?>"
                    >

                    <?php if (isset($errors["title"])): ?>

                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors["title"]); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="mb-3">

                    <label class="form-label">Author</label>

                    <input
                        type="text"
                        name="author"
                        class="form-control <?php echo isset($errors["author"]) ? 'is-invalid' : ''; ?>"
                        value="<?php echo htmlspecialchars($formData["author"]); ?>"
                    >

                    <?php if (isset($errors["author"])): ?>

                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors["author"]); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="mb-3">

                    <label class="form-label">Genre</label>

                    <select
                        name="genre"
                        class="form-select <?php echo isset($errors["genre"]) ? 'is-invalid' : ''; ?>"
                    >

                        <option value="">Select Genre</option>

                        <?php foreach ($genres as $genre): ?>

                            <option
                                value="<?php echo htmlspecialchars($genre); ?>"
                                <?php echo ($formData["genre"] == $genre) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($genre); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (isset($errors["genre"])): ?>

                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors["genre"]); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="mb-3">

                    <label class="form-label">Year</label>

                    <input
                        type="number"
                        name="year"
                        class="form-control <?php echo isset($errors["year"]) ? 'is-invalid' : ''; ?>"
                        value="<?php echo htmlspecialchars($formData["year"]); ?>"
                    >

                    <?php if (isset($errors["year"])): ?>

                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors["year"]); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="mb-3">

                    <label class="form-label">Pages</label>

                    <input
                        type="number"
                        name="pages"
                        class="form-control <?php echo isset($errors["pages"]) ? 'is-invalid' : ''; ?>"
                        value="<?php echo htmlspecialchars($formData["pages"]); ?>"
                    >

                    <?php if (isset($errors["pages"])): ?>

                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors["pages"]); ?>
                        </div>

                    <?php endif; ?>

                </div>

                <button class="btn btn-primary w-100">

                    <?php echo $editMode ? "Update Book" : "Add Book"; ?>

                </button>

            </form>

        </div>

        <div class="col-md-8">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h2>Books Library</h2>

                <form method="GET" class="d-flex">

                    <input
                        type="text"
                        name="search"
                        class="form-control me-2"
                        placeholder="Search..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                    <button class="btn btn-dark">
                        Search
                    </button>

                </form>

            </div>

            <table class="table table-striped table-hover table-bordered">

                <thead class="table-dark">

                <tr>

                    <th>#</th>

                    <th>
                        <a href="?sort=title" class="text-white text-decoration-none">
                            Title
                        </a>
                    </th>

                    <th>
                        <a href="?sort=author" class="text-white text-decoration-none">
                            Author
                        </a>
                    </th>

                    <th>Genre</th>

                    <th>
                        <a href="?sort=year" class="text-white text-decoration-none">
                            Year
                        </a>
                    </th>

                    <th>Pages</th>

                    <th>Actions</th>

                </tr>

                </thead>

                <tbody>

                <?php if (!empty($books)): ?>

                    <?php foreach ($books as $book): ?>

                        <tr>

                            <td><?php echo htmlspecialchars($book["id"]); ?></td>

                            <td><?php echo htmlspecialchars($book["title"]); ?></td>

                            <td><?php echo htmlspecialchars($book["author"]); ?></td>

                            <td><?php echo htmlspecialchars($book["genre"]); ?></td>

                            <td><?php echo htmlspecialchars($book["year"]); ?></td>

                            <td><?php echo htmlspecialchars($book["pages"]); ?></td>

                            <td>

                                <a
                                    href="?edit_id=<?php echo $book["id"]; ?>"
                                    class="btn btn-warning btn-sm"
                                >
                                    Edit
                                </a>

                                <button
                                    class="btn btn-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal<?php echo $book["id"]; ?>"
                                >
                                    Delete
                                </button>

                                <div
                                    class="modal fade"
                                    id="deleteModal<?php echo $book["id"]; ?>"
                                    tabindex="-1"
                                >

                                    <div class="modal-dialog">

                                        <div class="modal-content">

                                            <div class="modal-header">

                                                <h5 class="modal-title">
                                                    Confirm Delete
                                                </h5>

                                                <button
                                                    type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal"
                                                ></button>

                                            </div>

                                            <div class="modal-body">

                                                Are you sure you want to delete this book?

                                            </div>

                                            <div class="modal-footer">

                                                <button
                                                    type="button"
                                                    class="btn btn-secondary"
                                                    data-bs-dismiss="modal"
                                                >
                                                    Cancel
                                                </button>

                                                <form method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="delete_id"
                                                        value="<?php echo $book["id"]; ?>"
                                                    >

                                                    <button class="btn btn-danger">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="text-center">
                            No books found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
