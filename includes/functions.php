<?php
function getLowStockItems($conn) {
    $result = mysqli_query($conn,
        "SELECT * FROM ingredients
         WHERE stock_qty <= min_threshold
         ORDER BY stock_qty ASC"
    );
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function getAllIngredients($conn) {
    $result = mysqli_query($conn,
        "SELECT * FROM ingredients ORDER BY name ASC"
    );
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function getAllDishes($conn) {
    $result = mysqli_query($conn,
        "SELECT * FROM dishes ORDER BY name ASC"
    );
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function addStock($conn, $ingredient_id, $qty, $reason = 'Manual stock add') {
    $ingredient_id = (int)$ingredient_id;
    $qty           = (float)$qty;
    $reason        = mysqli_real_escape_string($conn, $reason);
    mysqli_query($conn,
        "UPDATE ingredients
         SET stock_qty = stock_qty + $qty
         WHERE id = $ingredient_id"
    );
    mysqli_query($conn,
        "INSERT INTO stock_logs (ingredient_id, change_qty, type, reason)
         VALUES ($ingredient_id, $qty, 'stock_in', '$reason')"
    );
}

function deductStock($conn, $dish_id, $qty_ordered = 1) {
    $dish_id     = (int)$dish_id;
    $qty_ordered = (int)$qty_ordered;
    $recipe = mysqli_fetch_all(
        mysqli_query($conn,
            "SELECT ri.*, i.name, i.stock_qty, i.unit
             FROM recipe_items ri
             JOIN ingredients i ON ri.ingredient_id = i.id
             WHERE ri.dish_id = $dish_id"),
        MYSQLI_ASSOC
    );
    foreach ($recipe as $item) {
        $used   = $item['qty_required'] * $qty_ordered;
        $ing_id = (int)$item['ingredient_id'];
        $reason = mysqli_real_escape_string($conn,
            "Order: dish_id={$dish_id} x{$qty_ordered}"
        );
        mysqli_query($conn,
            "UPDATE ingredients
             SET stock_qty = stock_qty - $used
             WHERE id = $ing_id"
        );
        mysqli_query($conn,
            "INSERT INTO stock_logs (ingredient_id, change_qty, type, reason)
             VALUES ($ing_id, -$used, 'deducted', '$reason')"
        );
    }
}
