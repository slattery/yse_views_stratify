<?php

declare(strict_types=1);

namespace Drupal\yse_views_stratify\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_views_stratify.
 */
class YseViewsStratifyHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_views_stratify') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_views_stratify.split']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Views Stratify module splits the rows of a view over two displays without overlap, such as featured content and the rest. It has no settings: the machine names of the displays turn it on. See <a href=":topic">Splitting a view into two sets of rows</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
