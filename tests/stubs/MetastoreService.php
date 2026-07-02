<?php

namespace Drupal\dkan_metastore;

use RootedData\RootedJsonData;

/**
 * Stub for unit tests. Declares methods used by ResourceIdResolver.
 */
class MetastoreService {

  /**
   * Get a metastore item.
   */
  public function get(string $schema_id, string $identifier, bool $published = TRUE): RootedJsonData {
    return new RootedJsonData('{}');
  }

}
