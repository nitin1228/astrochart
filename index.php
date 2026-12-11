<?php
include __DIR__ . '\layout\header.php';
?>
<div class="row mt-3">
    <div class="card">
        <div class="card-header">
            <h3>Enter Details</h3>
        </div>
        <form action="poster.php" method="post">
            <div class="card-body">
                <div class="col-lg-12 mt-2">
                    <label for="datetime">Select date and time:</label>
                    <input type="datetime-local" id="datetime" name="datetime" class="form-control">
                </div>
                <div class="col-lg-12 mt-2">
                    <input type="text" name="city" class="form-control" placeholder="enter name of city">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">ok</button>
            </div>
        </form>

    </div>
</div>
<?php include __DIR__ . '/layout/footer.php'; ?>