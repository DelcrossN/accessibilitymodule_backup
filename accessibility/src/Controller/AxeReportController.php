<?php

namespace Drupal\accessibility\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Psr\Log\LoggerInterface;

/**
 * Controller for handling Axe accessibility scan reports.
 */
class AxeReportController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The logger service.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Constructs a new AxeReportController.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger service.
   */
  public function __construct(Connection $database, LoggerInterface $logger) {
    $this->database = $database;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('logger.factory')->get('accessibility')
    );
  }

  /**
   * Display the test violations page.
   */
  public function testViolations() {
    return [
      '#theme' => 'accessibility_test_violations',
      '#attached' => [
        'library' => [
          'accessibility/accessibility_scanner',
        ],
      ],
    ];
  }

  /**
   * Save accessibility scan report from axe-core.
   *
   * Accepts POST data with the scan results and saves violations to the database.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object containing scan data.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response indicating success or failure.
   */
  public function saveReport(Request $request) {
    try {
      // Get the JSON data from the request
      $data = json_decode($request->getContent(), TRUE);
      
      if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \InvalidArgumentException('Invalid JSON data received');
      }

      // Validate required fields
      if (empty($data['url']) || !isset($data['violations'])) {
        throw new \InvalidArgumentException('Missing required fields: url and violations');
      }

      $url = $data['url'];
      $violations = $data['violations'];
      $timestamp = time();

      // First, delete any existing violations for this URL to avoid duplicates
      $this->database->delete('accessibility_violations')
        ->condition('scanned_url', $url)
        ->execute();

      // Insert new violations
      if (!empty($violations)) {
        $insert_query = $this->database->insert('accessibility_violations')
          ->fields([
            'scanned_url',
            'impact',
            'description', 
            'help_url',
            'nodes',
            'timestamp',
          ]);

        foreach ($violations as $violation) {
          // Extract violation data with fallbacks
          $impact = $violation['impact'] ?? 'minor';
          $description = $violation['description'] ?? $violation['help'] ?? 'Unknown issue';
          $help_url = $violation['helpUrl'] ?? '';
          
          // Serialize node data
          $nodes_data = serialize($violation['nodes'] ?? []);

          // Truncate description if too long for varchar(255)
          if (strlen($description) > 255) {
            $description = substr($description, 0, 252) . '...';
          }

          $insert_query->values([
            'scanned_url' => $url,
            'impact' => $impact,
            'description' => $description,
            'help_url' => $help_url,
            'nodes' => $nodes_data,
            'timestamp' => $timestamp,
          ]);
        }

        $insert_query->execute();
      }

      $this->logger->info('Saved accessibility scan report for @url with @count violations', [
        '@url' => $url,
        '@count' => count($violations),
      ]);

      return new JsonResponse([
        'status' => 'success',
        'message' => 'Report saved successfully',
        'violations_count' => count($violations),
        'url' => $url,
      ]);

    }
    catch (\Exception $e) {
      $this->logger->error('Failed to save accessibility report: @error', [
        '@error' => $e->getMessage(),
      ]);

      return new JsonResponse([
        'status' => 'error',
        'message' => 'Failed to save report: ' . $e->getMessage(),
      ], 500);
    }
  }

}
