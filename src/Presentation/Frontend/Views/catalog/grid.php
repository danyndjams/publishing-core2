<?php
// src/Presentation/Frontend/Views/catalog/grid.php

if (!isset($data) || !isset($data['books'])) {
    return;
}

$books = $data['books'];
?>

<div class="rapha-book-grid">
    <?php if (empty($books)): ?>
        <div class="rapha-no-books">
            <p>Aucun livre trouvé.</p>
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($books as $item): ?>
                <?php 
                $book = $item['book']; 
                $author = $item['author'] ?? null;
                ?>
                <div class="book-grid-item">
                    <a href="/book/<?php echo esc_attr($book->getId()); ?>" class="book-card">
                        <div class="book-cover">
                            <?php if ($book->getCoverImage()): ?>
                                <img src="<?php echo esc_url($book->getCoverImage()); ?>" 
                                     alt="<?php echo esc_attr($book->getTitle()); ?>">
                            <?php else: ?>
                                <div class="book-cover-placeholder">
                                    <span>📚</span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($book->getStatus()->isPublished()): ?>
                                <span class="book-status published">Publié</span>
                            <?php else: ?>
                                <span class="book-status draft">En préparation</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="book-info">
                            <h3 class="book-title"><?php echo esc_html($book->getTitle()); ?></h3>
                            
                            <?php if ($author): ?>
                                <div class="book-author">
                                    <?php echo esc_html($author->getFullName()); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="book-meta">
                                <?php if ($book->getPrice()->getAmount() > 0): ?>
                                    <span class="book-price">
                                        <?php echo esc_html($book->getPrice()->getFormatted()); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($book->getPageCount() > 0): ?>
                                    <span class="book-pages">
                                        <?php echo esc_html($book->getPageCount()); ?> pages
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>