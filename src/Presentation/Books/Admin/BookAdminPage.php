<?php
// src/Presentation/Books/Admin/BookAdminPage.php

namespace RaphaPublishing\Presentation\Books\Admin;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Books\ValueObject\ISBN;
use RaphaPublishing\Domain\Books\ValueObject\BookPrice;
use RaphaPublishing\Domain\Books\ValueObject\BookStatus;
use RaphaPublishing\Application\Books\UseCases\CreateBook;
use RaphaPublishing\Application\Books\UseCases\UpdateBook;
use RaphaPublishing\Application\Books\UseCases\DeleteBook;
use RaphaPublishing\Application\Books\DTO\BookData;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;

class BookAdminPage
{
    private BookRepositoryInterface $bookRepository;
    private AuthorRepositoryInterface $authorRepository;
    private CreateBook $createBook;
    private UpdateBook $updateBook;
    private DeleteBook $deleteBook;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        AuthorRepositoryInterface $authorRepository,
        CreateBook $createBook,
        UpdateBook $updateBook,
        DeleteBook $deleteBook
    ) {
        $this->bookRepository = $bookRepository;
        $this->authorRepository = $authorRepository;
        $this->createBook = $createBook;
        $this->updateBook = $updateBook;
        $this->deleteBook = $deleteBook;
    }

    public function render(): void
    {
        $action = $_GET['action'] ?? 'list';
        $id = (int)($_GET['id'] ?? 0);

        switch ($action) {
            case 'add':
                $this->renderAddForm();
                break;
            case 'edit':
                $this->renderEditForm($id);
                break;
            case 'delete':
                $this->handleDelete($id);
                break;
            default:
                $this->renderList();
                break;
        }
    }

    private function renderList(): void
    {
        $page = (int)($_GET['paged'] ?? 1);
        $perPage = 20;
        $search = $_GET['s'] ?? '';
        
        $books = $this->bookRepository->findAll($page, $perPage);
        $total = $this->bookRepository->count();
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">📖 Livres</h1>
            <a href="admin.php?page=rapha-books&action=add" class="page-title-action">➕ Ajouter un livre</a>
            
            <hr class="wp-header-end">
            
            <?php $this->showMessages(); ?>
            
            <div style="margin: 20px 0;">
                <form method="get">
                    <input type="hidden" name="page" value="rapha-books">
                    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Rechercher un livre...">
                    <button type="submit" class="button">🔍 Rechercher</button>
                </form>
            </div>
            
            <?php if (empty($books)): ?>
                <div style="background: #fff; padding: 40px; text-align: center; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="font-size: 18px; color: #787c82;">📚 Aucun livre pour le moment.</p>
                    <a href="admin.php?page=rapha-books&action=add" class="button button-primary">➕ Ajouter votre premier livre</a>
                </div>
            <?php else: ?>
                <div style="background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden;">
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th style="width: 80px;">Couverture</th>
                                <th>Titre</th>
                                <th style="width: 150px;">ISBN</th>
                                <th style="width: 150px;">Auteur</th>
                                <th style="width: 120px;">Statut</th>
                                <th style="width: 100px;">Prix</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?php echo esc_html($book->getId()); ?></td>
                                    <td>
                                        <?php if ($book->getCoverImage()): ?>
                                            <img src="<?php echo esc_url($book->getCoverImage()); ?>" style="width: 50px; height: 70px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 70px; background: #f0f0f1; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 24px;">📚</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html($book->getTitle()); ?></strong>
                                        <?php if ($book->getSubtitle()): ?>
                                            <br><small style="color: #787c82;"><?php echo esc_html($book->getSubtitle()); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?php echo esc_html($book->getIsbn()); ?></code></td>
                                    <td>
                                        <?php
                                        $author = null;
                                        if ($book->getAuthorId()) {
                                            $author = $this->authorRepository->findById($book->getAuthorId());
                                        }
                                        echo esc_html($author ? $author->getFullName() : 'Non assigné');
                                        ?>
                                    </td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($book->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($book->getStatus()->getColor()); ?>; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                            <?php echo esc_html($book->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($book->getPrice()->getFormatted()); ?></td>
                                    <td>
                                        <a href="admin.php?page=rapha-books&action=edit&id=<?php echo esc_attr($book->getId()); ?>" class="button button-small">✏️ Éditer</a>
                                        <a href="admin.php?page=rapha-books&action=delete&id=<?php echo esc_attr($book->getId()); ?>" class="button button-small" style="color: #d63638;" onclick="return confirm('Supprimer définitivement ce livre ?')">🗑️</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php
                $totalPages = ceil($total / $perPage);
                if ($totalPages > 1):
                ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo paginate_links([
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'total' => $totalPages,
                            'current' => $page
                        ]);
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div style="margin-top: 20px; background: #f6f7f7; padding: 15px; border-radius: 8px;">
                <p style="margin: 0; color: #787c82;">
                    💡 <strong>API :</strong> 
                    <code>GET /wp-json/rapha/v1/books</code> | 
                    <code>POST /wp-json/rapha/v1/books</code>
                </p>
            </div>
        </div>
        <?php
    }

    private function renderAddForm(): void
    {
        $authors = $this->authorRepository->findActive();
        $statuses = BookStatus::getAll();
        ?>
        <div class="wrap">
            <h1>📖 Ajouter un livre</h1>
            
            <form method="post" action="" enctype="multipart/form-data" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_book_action', 'rapha_book_nonce'); ?>
                <input type="hidden" name="action" value="add_book">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="title">Titre *</label></th>
                        <td>
                            <input type="text" id="title" name="title" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="subtitle">Sous-titre</label></th>
                        <td>
                            <input type="text" id="subtitle" name="subtitle" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="isbn">ISBN *</label></th>
                        <td>
                            <input type="text" id="isbn" name="isbn" class="regular-text" placeholder="978-2-1234-5678-9" required>
                            <p class="description">Format : 978-2-1234-5678-9 (ISBN-13) ou 2-1234-5678-9 (ISBN-10)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="description">Description</label></th>
                        <td>
                            <textarea id="description" name="description" rows="5" class="large-text"></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="author_id">Auteur *</label></th>
                        <td>
                            <select id="author_id" name="author_id" required>
                                <option value="">Sélectionner un auteur</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo esc_attr($author->getId()); ?>">
                                        <?php echo esc_html($author->getFullName()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <a href="admin.php?page=rapha-authors&action=add" target="_blank">➕ Nouvel auteur</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="price">Prix (€)</label></th>
                        <td>
                            <input type="number" id="price" name="price" step="0.01" min="0" class="small-text" value="0.00">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="page_count">Nombre de pages</label></th>
                        <td>
                            <input type="number" id="page_count" name="page_count" min="0" class="small-text" value="0">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="language">Langue</label></th>
                        <td>
                            <select id="language" name="language">
                                <option value="fr">Français</option>
                                <option value="en">Anglais</option>
                                <option value="es">Espagnol</option>
                                <option value="de">Allemand</option>
                                <option value="it">Italien</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>">
                                        <?php echo esc_html((new BookStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tags">Tags</label></th>
                        <td>
                            <input type="text" id="tags" name="tags" class="regular-text" placeholder="roman, policier, historique">
                            <p class="description">Séparés par des virgules</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Enregistrer</button>
                    <a href="admin.php?page=rapha-books" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function renderEditForm(int $id): void
    {
        $book = $this->bookRepository->findById($id);
        if (!$book) {
            echo '<div class="wrap"><div class="notice notice-error"><p>Livre non trouvé.</p></div></div>';
            return;
        }

        $authors = $this->authorRepository->findActive();
        $statuses = BookStatus::getAll();
        ?>
        <div class="wrap">
            <h1>📖 Modifier le livre</h1>
            
            <form method="post" action="" enctype="multipart/form-data" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_book_action', 'rapha_book_nonce'); ?>
                <input type="hidden" name="action" value="edit_book">
                <input type="hidden" name="book_id" value="<?php echo esc_attr($book->getId()); ?>">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="title">Titre *</label></th>
                        <td>
                            <input type="text" id="title" name="title" class="regular-text" value="<?php echo esc_attr($book->getTitle()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="subtitle">Sous-titre</label></th>
                        <td>
                            <input type="text" id="subtitle" name="subtitle" class="regular-text" value="<?php echo esc_attr($book->getSubtitle()); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="isbn">ISBN *</label></th>
                        <td>
                            <input type="text" id="isbn" name="isbn" class="regular-text" value="<?php echo esc_attr($book->getIsbn()); ?>" required>
                            <p class="description">Format : 978-2-1234-5678-9 (ISBN-13) ou 2-1234-5678-9 (ISBN-10)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="description">Description</label></th>
                        <td>
                            <textarea id="description" name="description" rows="5" class="large-text"><?php echo esc_textarea($book->getDescription()); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="author_id">Auteur *</label></th>
                        <td>
                            <select id="author_id" name="author_id" required>
                                <option value="">Sélectionner un auteur</option>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo esc_attr($author->getId()); ?>" <?php selected($book->getAuthorId(), $author->getId()); ?>>
                                        <?php echo esc_html($author->getFullName()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <a href="admin.php?page=rapha-authors&action=add" target="_blank">➕ Nouvel auteur</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="price">Prix (€)</label></th>
                        <td>
                            <input type="number" id="price" name="price" step="0.01" min="0" class="small-text" value="<?php echo esc_attr($book->getPrice()->getAmount()); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="page_count">Nombre de pages</label></th>
                        <td>
                            <input type="number" id="page_count" name="page_count" min="0" class="small-text" value="<?php echo esc_attr($book->getPageCount()); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="language">Langue</label></th>
                        <td>
                            <select id="language" name="language">
                                <option value="fr" <?php selected($book->getLanguage(), 'fr'); ?>>Français</option>
                                <option value="en" <?php selected($book->getLanguage(), 'en'); ?>>Anglais</option>
                                <option value="es" <?php selected($book->getLanguage(), 'es'); ?>>Espagnol</option>
                                <option value="de" <?php selected($book->getLanguage(), 'de'); ?>>Allemand</option>
                                <option value="it" <?php selected($book->getLanguage(), 'it'); ?>>Italien</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>" <?php selected($book->getStatus()->getValue(), $status); ?>>
                                        <?php echo esc_html((new BookStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="tags">Tags</label></th>
                        <td>
                            <input type="text" id="tags" name="tags" class="regular-text" value="<?php echo esc_attr(implode(', ', $book->getTags())); ?>" placeholder="roman, policier, historique">
                            <p class="description">Séparés par des virgules</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Mettre à jour</button>
                    <a href="admin.php?page=rapha-books" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function handleDelete(int $id): void
    {
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'rapha_delete_book_' . $id)) {
            wp_die('Nonce invalide.');
        }

        try {
            $this->deleteBook->execute($id);
            $this->setMessage('success', 'Livre supprimé avec succès.');
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }

        wp_redirect(admin_url('admin.php?page=rapha-books'));
        exit;
    }

    public function handlePost(): void
    {
        if (!isset($_POST['rapha_book_nonce']) || !wp_verify_nonce($_POST['rapha_book_nonce'], 'rapha_book_action')) {
            return;
        }

        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'add_book') {
                $this->handleAddBook();
            } elseif ($action === 'edit_book') {
                $this->handleEditBook();
            }
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }
    }

    private function handleAddBook(): void
    {
        $data = new BookData();
        $data->title = $_POST['title'] ?? '';
        $data->subtitle = $_POST['subtitle'] ?? '';
        $data->isbn = $_POST['isbn'] ?? '';
        $data->description = $_POST['description'] ?? '';
        $data->authorId = (int)($_POST['author_id'] ?? 0);
        $data->price = (float)($_POST['price'] ?? 0);
        $data->pageCount = (int)($_POST['page_count'] ?? 0);
        $data->language = $_POST['language'] ?? 'fr';
        $data->tags = array_map('trim', explode(',', $_POST['tags'] ?? ''));
        
        $errors = $data->validate();
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }

        $this->createBook->execute($data);
        $this->setMessage('success', 'Livre créé avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-books'));
        exit;
    }

    private function handleEditBook(): void
    {
        $id = (int)($_POST['book_id'] ?? 0);
        if (!$id) {
            throw new Exception('ID de livre manquant.');
        }

        $data = new BookData();
        $data->title = $_POST['title'] ?? '';
        $data->subtitle = $_POST['subtitle'] ?? '';
        $data->isbn = $_POST['isbn'] ?? '';
        $data->description = $_POST['description'] ?? '';
        $data->authorId = (int)($_POST['author_id'] ?? 0);
        $data->price = (float)($_POST['price'] ?? 0);
        $data->pageCount = (int)($_POST['page_count'] ?? 0);
        $data->language = $_POST['language'] ?? 'fr';
        $data->tags = array_map('trim', explode(',', $_POST['tags'] ?? ''));

        $this->updateBook->execute($id, $data);
        $this->setMessage('success', 'Livre mis à jour avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-books'));
        exit;
    }

    private function setMessage(string $type, string $message): void
    {
        set_transient('rapha_admin_message', [
            'type' => $type,
            'message' => $message
        ], 30);
    }

    private function showMessages(): void
    {
        $message = get_transient('rapha_admin_message');
        if ($message) {
            $class = $message['type'] === 'success' ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($message['message']) . '</p></div>';
            delete_transient('rapha_admin_message');
        }
    }
}