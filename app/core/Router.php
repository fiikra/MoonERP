<?php
/**
 * App Core Router
 * Parses the URL and loads the corresponding controller and method.
 * URL format: /controller/method/params
 */
class Router {
    protected $currentController = 'HomeController'; // Default controller
    protected $currentMethod = 'index';             // Default method
    protected $params = [];                         // Parameters from URL

    public function __construct() {
        $url = $this->getUrl();

        // --- 1. Determine the Controller ---
        // Look in 'app/controllers' for the first part of the URL.
        // ucwords() capitalizes the first letter.
        if (isset($url[0]) && file_exists('app/controllers/' . ucwords($url[0]) . 'Controller.php')) {
            // If the controller exists, set it as the current controller
            $this->currentController = ucwords($url[0]) . 'Controller';
            // Unset the controller from the URL array
            unset($url[0]);
        }

        // Require the controller file
        require_once 'app/controllers/' . $this->currentController . '.php';

        // Instantiate the controller class, e.g., new PagesController;
        $this->currentController = new $this->currentController;

        // --- 2. Determine the Method ---
        // Look for the second part of the URL.
        if (isset($url[1])) {
            // Check if the method exists in the controller
            if (method_exists($this->currentController, $url[1])) {
                $this->currentMethod = $url[1];
                // Unset the method from the URL array
                unset($url[1]);
            } else {
                // If method doesn't exist, log an error or show a 404 page
                // For now, we'll just die with a message for debugging.
                die("Error: Method '{$url[1]}' does not exist in controller.");
            }
        }

        // --- 3. Get URL Parameters ---
        // Any remaining parts of the URL are parameters
        $this->params = $url ? array_values($url) : [];

        // --- 4. Call the Controller Method with Parameters ---
        // This is the final step that runs the application logic.
        call_user_func_array([$this->currentController, $this->currentMethod], $this->params);
    }

    /**
     * Gets the URL from the '?url=' query string, sanitizes it,
     * and splits it into an array.
     * @return array The URL parts.
     */
    public function getUrl() {
        if (isset($_GET['url'])) {
            // Remove the trailing slash, if any
            $url = rtrim($_GET['url'], '/');
            // Sanitize the URL to prevent malicious characters
            $url = filter_var($url, FILTER_SANITIZE_URL);
            // Split the URL into an array by slashes
            return explode('/', $url);
        }
        // Return an empty array if no URL is provided
        return [];
    }
}
?>
