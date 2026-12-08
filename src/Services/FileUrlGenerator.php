<?php

declare(strict_types=1);

namespace Drupal\edw_document\Services;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Decorates the file URL generator to handle root-relative altered URLs.
 */
final class FileUrlGenerator implements FileUrlGeneratorInterface {

  /**
   * Constructs a new FileUrlGenerator.
   *
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $inner
   *   The decorated file URL generator.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   */
  public function __construct(
    private readonly FileUrlGeneratorInterface $inner,
    private readonly RequestStack $requestStack,
    private readonly ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function generateString(string $uri): string {
    return $this->inner->generateString($uri);
  }

  /**
   * {@inheritdoc}
   */
  public function generateAbsoluteString(string $uri): string {
    $url = $this->inner->generateAbsoluteString($uri);
    $request = $this->requestStack->getCurrentRequest();
    if ($request && str_starts_with($url, '/') && !str_starts_with($url, '//')) {
      $url = $request->getSchemeAndHttpHost() . $url;
    }
    return $url;
  }

  /**
   * {@inheritdoc}
   */
  public function generate(string $uri): Url {
    $altered = $uri;
    $this->moduleHandler->alter('file_url', $altered);
    if (StreamWrapperManager::getScheme($altered) || !str_starts_with($altered, '/') || str_starts_with($altered, '//')) {
      return $this->inner->generate($uri);
    }
    $options = UrlHelper::parse($altered);
    $path = $options['path'];
    unset($options['path']);
    $baseUrl = $this->requestStack->getCurrentRequest()?->getBaseUrl() ?? '';
    if ($baseUrl !== '' && ($path === $baseUrl || str_starts_with($path, $baseUrl . '/'))) {
      $path = substr($path, strlen($baseUrl)) ?: '/';
    }
    return Url::fromUri('base:' . $path, $options);
  }

  /**
   * {@inheritdoc}
   */
  public function transformRelative(string $file_url, bool $root_relative = TRUE): string {
    return $this->inner->transformRelative($file_url, $root_relative);
  }

}
