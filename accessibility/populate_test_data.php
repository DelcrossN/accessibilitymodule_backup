<?php
// Populate test data for accessibility violations table

use Drupal\Core\Database\Connection;

/**
 * Populate test accessibility violations data.
 * 
 * This script should be run via Drush or a controller to populate
 * the accessibility_violations table with sample data for testing.
 */
function populate_accessibility_test_data() {
  $database = \Drupal::database();
  
  // Clear existing data first
  $database->delete('accessibility_violations')->execute();
  
  // Sample URLs and violations data
  $test_data = [
    [
      'scanned_url' => 'https://drupal-gptbot-ddev.site/',
      'violations' => [
        [
          'impact' => 'critical',
          'description' => 'Images must have alternate text',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/image-alt',
          'nodes' => [['target' => ['.hero-image'], 'html' => '<img src="/hero.jpg">']],
        ],
        [
          'impact' => 'serious',
          'description' => 'Elements must have sufficient color contrast',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/color-contrast',
          'nodes' => [['target' => ['#main-nav'], 'html' => '<a class="nav-link">About</a>']],
        ],
      ],
    ],
    [
      'scanned_url' => 'https://drupal-gptbot-ddev.site/accessibility/test-violations',
      'violations' => [
        [
          'impact' => 'critical',
          'description' => 'Form elements must have labels',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/label',
          'nodes' => [['target' => ['#search-input'], 'html' => '<input type="text" id="search-input">']],
        ],
        [
          'impact' => 'serious',
          'description' => 'Buttons must have discernible text',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/button-name',
          'nodes' => [['target' => ['#submit-btn'], 'html' => '<button id="submit-btn"></button>']],
        ],
        [
          'impact' => 'moderate',
          'description' => 'Page must have a main landmark',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/landmark-one-main',
          'nodes' => [['target' => ['body'], 'html' => '<body>...</body>']],
        ],
        [
          'impact' => 'minor',
          'description' => 'Headings should not skip levels',
          'help_url' => 'https://dequeuniversity.com/rules/axe/4.4/heading-order',
          'nodes' => [['target' => ['h4'], 'html' => '<h4>Skipped from h2</h4>']],
        ],
      ],
    ],
  ];
  
  $timestamp = time();
  
  foreach ($test_data as $page_data) {
    $url = $page_data['scanned_url'];
    
    foreach ($page_data['violations'] as $violation) {
      $database->insert('accessibility_violations')
        ->fields([
          'scanned_url' => $url,
          'impact' => $violation['impact'],
          'description' => $violation['description'],
          'help_url' => $violation['help_url'],
          'nodes' => serialize($violation['nodes']),
          'timestamp' => $timestamp,
        ])
        ->execute();
    }
  }
  
  \Drupal::logger('accessibility')->info('Populated test accessibility violation data');
}

// If running via drush
if (function_exists('drush_log')) {
  populate_accessibility_test_data();
  drush_log('Accessibility test data populated successfully', 'success');
}
?>
