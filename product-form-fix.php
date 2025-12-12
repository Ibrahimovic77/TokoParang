<?php
// Test: Count characters in bind_param string
$test_string = "ssdiidsdsi";
echo "String length: " . strlen($test_string) . "\n";
echo "Characters: ";
for($i = 0; $i < strlen($test_string); $i++) {
    echo $test_string[$i] . " ";
}
echo "\n";
// Correct string with 11 characters:
// s s d i i d s d s s i
// 1 2 3 4 5 6 7 8 9 10 11
$correct_string = "ssdiidsdsi"; // Add 'i' at the end
echo "Correct string length: " . strlen($correct_string) . "\n";
?>

