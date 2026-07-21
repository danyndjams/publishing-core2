<?php
// src/Presentation/Frontend/Views/catalog/filters.php

if (!isset($data) || !isset($data['filters']) || !isset($data['authors'])) {
    return;
}

$filters = $data['filters'];
$authors = $data['authors'];
?>

<div class="rapha-catalog-filters">
    <form method="get" action="" class="rapha-filters-form">
        <div class="filter-group">
            <label for="search">Rechercher :</label>
            <input type="text" 
                   id="search" 
                   name="search" 
                   value="<?php echo esc_attr($filters['search'] ?? ''); ?>" 
                   placeholder="Rechercher un livre...">
        </div>

        <div class="filter-group">
            <label for="author_id">Auteur :</label>
            <select id="author_id" name="author_id">
                <option value="">Tous les auteurs</option>
                <?php foreach ($authors as $author): ?>
                    <option value="<?php echo esc_attr($author->getId()); ?>" 
                            <?php selected($filters['author_id'], $author->getId()); ?>>
                        <?php echo esc_html($author->getFullName()); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="sort">Trier par :</label>
            <select id="sort" name="sort">
                <option value="newest" <?php selected($filters['sort'], 'newest'); ?>>Plus récents</option>
                <option value="oldest" <?php selected($filters['sort'], 'oldest'); ?>>Plus anciens</option>
                <option value="title_asc" <?php selected($filters['sort'], 'title_asc'); ?>>Titre A-Z</option>
                <option value="title_desc" <?php selected($filters['sort'], 'title_desc'); ?>>Titre Z-A</option>
            </select>
        </div>

        <button type="submit" class="filter-submit">Filtrer</button>
        <?php if (!empty($filters['search']) || !empty($filters['author_id']) || $filters['sort'] !== 'newest'): ?>
            <a href="?" class="filter-reset">Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>