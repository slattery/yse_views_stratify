<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Kernel;

use Drupal\Core\Database\Database;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests how the rows of a view are split.
 */
#[Group('yse_views_stratify')]
#[RunTestsInSeparateProcesses]
class StratifyTest extends StratifyKernelTestBase {

  /**
   * Tests that each row is in one of the two displays.
   */
  public function testSplit(): void {
    $rest = $this->createNodes(2);
    $top = $this->createNodes(2, ['promote' => 1]);
    $this->createView();
    $this->assertSplit($top, $rest);
    $this->assertSame([...$rest, ...$top], $this->ids('plain'));
  }

  /**
   * Tests a view in which no row is stratified.
   */
  public function testNothingStratified(): void {
    $rest = $this->createNodes(2);
    $this->createView();
    $this->assertSplit([], $rest);
  }

  /**
   * Tests that the stratify query runs once for several displays.
   */
  public function testStratifyQueryRunsOnce(): void {
    $rest = $this->createNodes(1);
    $top = $this->createNodes(1, ['promote' => 1]);
    $this->createView();
    Database::startLog('stratify');
    $this->assertSplit($top, $rest);
    $queries = array_filter(
      Database::getLog('stratify'),
      fn($query) => str_contains($query['query'], 'promote'),
    );
    $this->assertCount(1, $queries);
  }

  /**
   * Tests that the stratified rows are only remembered for one request.
   */
  public function testServiceReset(): void {
    $this->createNodes(1, ['promote' => 1]);
    $this->createView();
    $this->assertSplit([1], []);
    $this->createNodes(1, ['promote' => 1]);
    // The new container has a new service, as in a new request.
    $this->container->get('kernel')->rebuildContainer();
    $this->assertSplit([1, 2], []);
  }

  /**
   * Tests a stratify query with a fixed number of rows.
   */
  public function testLimitedStratifyQuery(): void {
    $top = $this->createNodes(3, ['promote' => 1]);
    $this->createView([], [
      'pager' => ['type' => 'some', 'options' => ['items_per_page' => 2, 'offset' => 0]],
    ]);
    $this->assertSplit([$top[0], $top[1]], [$top[2]]);
  }

  /**
   * Tests that the page in the address does not change the split.
   */
  public function testPagedStratifyQuery(): void {
    foreach ([0, 0, 1, 0, 1, 0, 1, 0] as $promote) {
      $this->createNodes(1, ['promote' => $promote]);
    }
    $pager = fn(int $items) => [
      'pager' => ['type' => 'full', 'options' => ['items_per_page' => $items, 'id' => 0]],
    ];
    $view = $this->createView([], $pager(2));
    $displays = $view->get('display');
    $displays[self::REMAINDER]['display_options'] = $pager(3) + ['defaults' => ['pager' => FALSE]];
    $view->set('display', $displays)->save();

    // The stratify query selects 3 and 5. The third promoted node, 7, is one of
    // the others.
    $this->setPage(1);
    $this->assertSplit([3, 5], [6, 7, 8]);
    $this->setPage(0);
    $this->assertSplit([3, 5], [1, 2, 4]);
  }

  /**
   * Starts a new request for a page of the pager.
   */
  protected function setPage(int $page): void {
    $request = Request::create('/', 'GET', ['page' => (string) $page]);
    $request->setSession($this->container->get('request_stack')->getSession());
    $this->container->get('request_stack')->push($request);
    $this->container->set('yse_views_stratify.views_stratify', NULL);
  }

  /**
   * Tests that a display with both markers is not filtered.
   */
  public function testConflictingMarkers(): void {
    $ids = $this->createNodes(1, ['promote' => 1]);
    $ids = [...$ids, ...$this->createNodes(1)];
    $view = $this->createView();
    $displays = $view->get('display');
    $displays['exclusive_rows_remainder_rows'] = ['id' => 'exclusive_rows_remainder_rows'] + $displays['plain'];
    $view->set('display', $displays)->save();
    $this->assertSame($ids, $this->ids('exclusive_rows_remainder_rows'));
  }

  /**
   * Tests that the stratify query must be an Embed display.
   */
  public function testStratifyQueryOfOtherType(): void {
    $ids = $this->createNodes(1, ['promote' => 1]);
    $view = $this->createView();
    $displays = $view->get('display');
    $displays['embed_stratify_query']['display_plugin'] = 'block';
    $view->set('display', $displays)->save();
    $this->assertSplit($ids, $ids);
  }

  /**
   * Tests a view of users.
   */
  public function testUsers(): void {
    User::create(['uid' => 3, 'name' => 'Top', 'status' => 1])->save();
    $this->createView([
      'fields' => ['name' => $this->handler('name', 'field', [], 'users_field_data')],
      'sorts' => ['uid' => $this->handler('uid', 'standard', [], 'users_field_data')],
    ], [
      'filters' => ['name' => $this->handler('name', 'string', ['value' => 'Top'], 'users_field_data')],
    ], ['base_table' => 'users_field_data', 'base_field' => 'uid']);
    $this->assertSame([3], $this->ids(self::EXCLUSIVE));
    $this->assertNotContains(3, $this->ids(self::REMAINDER));
    $this->assertContains(2, $this->ids(self::REMAINDER));
  }

  /**
   * Tests a view of content revisions, whose ID field is the revision ID.
   */
  public function testRevisions(): void {
    $this->createNodes(1);
    $this->createNodes(1, ['promote' => 1]);
    $this->createView([
      'fields' => ['title' => $this->handler('title', 'field', [], 'node_field_revision')],
      'sorts' => ['vid' => $this->handler('vid', 'standard', [], 'node_field_revision')],
    ], [
      'filters' => ['promote' => $this->handler('promote', 'boolean', ['value' => '1'], 'node_field_revision')],
    ], ['base_table' => 'node_field_revision', 'base_field' => 'vid']);
    $this->assertSplit([2], [1]);
  }

}
