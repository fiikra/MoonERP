<?php
/**
 * Base Controller
 * This loads the models and views. It now includes two methods for rendering:
 * - view(): Renders a full page with header and footer.
 * - simpleView(): Renders only the view content, without the layout.
 */
class Controller {
    /**
     * Loads a model file.
     * @param string $model The name of the model.
     * @return object The instantiated model.
     */

     protected $renderLayout = true;
    public function model($model) {
        // Require model file
        require_once 'app/models/' . $model . '.php';
        // Instantiate model
        return new $model();
    }

    /**
     * Loads a view file with its data, wrapped by the header and footer.
     * @param string $view The view file to load (e.g., 'utilisateurs/login').
     * @param array $data Data to pass to the view.
     */
    public function view($view, $data = []) {
        $viewFile = 'app/views/' . $view . '.php';

        if (file_exists($viewFile)) {
            // The extract function turns array keys into variables.
            // e.g., $data['titre'] becomes $titre
            extract($data);
            
            // Require the header
            require_once 'app/views/includes/header.php';
            // Require the main view content
            require_once $viewFile;
            // Require the footer
            require_once 'app/views/includes/footer.php';
        } else {
            // View does not exist
            die("La vue n'existe pas : " . $viewFile);
        }
    }

    /**
     * NEW METHOD
     * Loads a simple view, without the header and footer.
     * Ideal for print pages or AJAX responses.
     * @param string $view The path to the view file.
     * @param array $data The data to pass to the view.
     */
    public function simpleView($view, $data = []) {
        $viewFile = 'app/views/' . $view . '.php';

        if (file_exists($viewFile)) {
            // Make data accessible as variables
            extract($data);
            
            // Include ONLY the view file
            require_once $viewFile;
        } else {
            die("La vue simple n'existe pas : " . $viewFile);
        }
    }

    public function setNoRender() {
        $this->renderLayout = false;
    }
}
