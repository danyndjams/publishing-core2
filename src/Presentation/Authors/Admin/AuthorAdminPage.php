<?php
// src/Presentation/Authors/Admin/AuthorAdminPage.php

namespace RaphaPublishing\Presentation\Authors\Admin;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorBiography;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorStatus;
use RaphaPublishing\Application\Authors\UseCases\CreateAuthor;
use RaphaPublishing\Application\Authors\UseCases\UpdateAuthor;
use RaphaPublishing\Application\Authors\UseCases\DeleteAuthor;
use RaphaPublishing\Application\Authors\DTO\AuthorData;

class AuthorAdminPage
{
    private AuthorRepositoryInterface $authorRepository;
    private CreateAuthor $createAuthor;
    private UpdateAuthor $updateAuthor;
    private DeleteAuthor $deleteAuthor;

    public function __construct(
        AuthorRepositoryInterface $authorRepository,
        CreateAuthor $createAuthor,
        UpdateAuthor $updateAuthor,
        DeleteAuthor $deleteAuthor
    ) {
        $this->authorRepository = $authorRepository;
        $this->createAuthor = $createAuthor;
        $this->updateAuthor = $updateAuthor;
        $this->deleteAuthor = $deleteAuthor;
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
        
        $authors = $this->authorRepository->findAll($page, $perPage);
        $total = $this->authorRepository->count();
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">👤 Auteurs</h1>
            <a href="admin.php?page=rapha-authors&action=add" class="page-title-action">➕ Ajouter un auteur</a>
            
            <hr class="wp-header-end">
            
            <?php $this->showMessages(); ?>
            
            <div style="margin: 20px 0;">
                <form method="get">
                    <input type="hidden" name="page" value="rapha-authors">
                    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Rechercher un auteur...">
                    <button type="submit" class="button">🔍 Rechercher</button>
                </form>
            </div>
            
            <?php if (empty($authors)): ?>
                <div style="background: #fff; padding: 40px; text-align: center; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="font-size: 18px; color: #787c82;">👤 Aucun auteur pour le moment.</p>
                    <a href="admin.php?page=rapha-authors&action=add" class="button button-primary">➕ Ajouter votre premier auteur</a>
                </div>
            <?php else: ?>
                <div style="background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden;">
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th style="width: 80px;">Avatar</th>
                                <th>Nom complet</th>
                                <th style="width: 200px;">Email</th>
                                <th style="width: 120px;">Statut</th>
                                <th style="width: 100px;">📚 Livres</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($authors as $author): ?>
                                <tr>
                                    <td><?php echo esc_html($author->getId()); ?></td>
                                    <td>
                                        <?php if ($author->getAvatar()): ?>
                                            <img src="<?php echo esc_url($author->getAvatar()); ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 50px; border-radius: 50%; background: #f0f0f1; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                                                <?php echo esc_html($author->getInitials()); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html($author->getFullName()); ?></strong>
                                        <br><small style="color: #787c82;"><?php echo esc_html($author->getDisplayName()); ?></small>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo esc_attr($author->getEmail()); ?>">
                                            <?php echo esc_html($author->getEmail() ?: 'Non renseigné'); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span style="background: <?php echo esc_attr($author->getStatus()->getColor()); ?>20; color: <?php echo esc_attr($author->getStatus()->getColor()); ?>; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 500;">
                                            <?php echo esc_html($author->getStatus()->getLabel()); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $bookCount = 0;
                                        // On pourrait compter les livres de l'auteur ici
                                        echo esc_html($bookCount);
                                        ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?page=rapha-authors&action=edit&id=<?php echo esc_attr($author->getId()); ?>" class="button button-small">✏️ Éditer</a>
                                        <a href="admin.php?page=rapha-authors&action=delete&id=<?php echo esc_attr($author->getId()); ?>" class="button button-small" style="color: #d63638;" onclick="return confirm('Supprimer définitivement cet auteur ?')">🗑️</a>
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
        </div>
        <?php
    }

    private function renderAddForm(): void
    {
        $statuses = AuthorStatus::getAll();
        ?>
        <div class="wrap">
            <h1>👤 Ajouter un auteur</h1>
            
            <form method="post" action="" enctype="multipart/form-data" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_author_action', 'rapha_author_nonce'); ?>
                <input type="hidden" name="action" value="add_author">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="first_name">Prénom *</label></th>
                        <td>
                            <input type="text" id="first_name" name="first_name" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="last_name">Nom *</label></th>
                        <td>
                            <input type="text" id="last_name" name="last_name" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="middle_name">Deuxième prénom</label></th>
                        <td>
                            <input type="text" id="middle_name" name="middle_name" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="prefix">Préfixe (Dr, Pr, etc.)</label></th>
                        <td>
                            <input type="text" id="prefix" name="prefix" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="suffix">Suffixe (Jr, Sr, etc.)</label></th>
                        <td>
                            <input type="text" id="suffix" name="suffix" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="email">Email *</label></th>
                        <td>
                            <input type="email" id="email" name="email" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="phone">Téléphone</label></th>
                        <td>
                            <input type="tel" id="phone" name="phone" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="website">Site web</label></th>
                        <td>
                            <input type="url" id="website" name="website" class="regular-text" placeholder="https://monsite.com">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="biography">Biographie</label></th>
                        <td>
                            <textarea id="biography" name="biography" rows="6" class="large-text"></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="nationality">Nationalité</label></th>
                        <td>
                            <input type="text" id="nationality" name="nationality" class="regular-text" placeholder="Française, Américaine, etc.">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="birth_date">Date de naissance</label></th>
                        <td>
                            <input type="date" id="birth_date" name="birth_date" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>">
                                        <?php echo esc_html((new AuthorStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="specialties">Spécialités</label></th>
                        <td>
                            <input type="text" id="specialties" name="specialties" class="regular-text" placeholder="Roman, Poésie, Essai">
                            <p class="description">Séparées par des virgules</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Enregistrer</button>
                    <a href="admin.php?page=rapha-authors" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function renderEditForm(int $id): void
    {
        $author = $this->authorRepository->findById($id);
        if (!$author) {
            echo '<div class="wrap"><div class="notice notice-error"><p>Auteur non trouvé.</p></div></div>';
            return;
        }

        $statuses = AuthorStatus::getAll();
        ?>
        <div class="wrap">
            <h1>👤 Modifier l'auteur</h1>
            
            <form method="post" action="" enctype="multipart/form-data" style="max-width: 800px; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <?php wp_nonce_field('rapha_author_action', 'rapha_author_nonce'); ?>
                <input type="hidden" name="action" value="edit_author">
                <input type="hidden" name="author_id" value="<?php echo esc_attr($author->getId()); ?>">
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="first_name">Prénom *</label></th>
                        <td>
                            <input type="text" id="first_name" name="first_name" class="regular-text" value="<?php echo esc_attr($author->getName()->getFirstName()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="last_name">Nom *</label></th>
                        <td>
                            <input type="text" id="last_name" name="last_name" class="regular-text" value="<?php echo esc_attr($author->getName()->getLastName()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="middle_name">Deuxième prénom</label></th>
                        <td>
                            <input type="text" id="middle_name" name="middle_name" class="regular-text" value="<?php echo esc_attr($author->getName()->getMiddleName() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="prefix">Préfixe (Dr, Pr, etc.)</label></th>
                        <td>
                            <input type="text" id="prefix" name="prefix" class="regular-text" value="<?php echo esc_attr($author->getName()->getPrefix() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="suffix">Suffixe (Jr, Sr, etc.)</label></th>
                        <td>
                            <input type="text" id="suffix" name="suffix" class="regular-text" value="<?php echo esc_attr($author->getName()->getSuffix() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="email">Email *</label></th>
                        <td>
                            <input type="email" id="email" name="email" class="regular-text" value="<?php echo esc_attr($author->getEmail()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="phone">Téléphone</label></th>
                        <td>
                            <input type="tel" id="phone" name="phone" class="regular-text" value="<?php echo esc_attr($author->getPhone() ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="website">Site web</label></th>
                        <td>
                            <input type="url" id="website" name="website" class="regular-text" value="<?php echo esc_attr($author->getWebsite() ?? ''); ?>" placeholder="https://monsite.com">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="biography">Biographie</label></th>
                        <td>
                            <textarea id="biography" name="biography" rows="6" class="large-text"><?php echo esc_textarea($author->getBiography()->getContent()); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="nationality">Nationalité</label></th>
                        <td>
                            <input type="text" id="nationality" name="nationality" class="regular-text" value="<?php echo esc_attr($author->getNationality() ?? ''); ?>" placeholder="Française, Américaine, etc.">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="birth_date">Date de naissance</label></th>
                        <td>
                            <input type="date" id="birth_date" name="birth_date" class="regular-text" value="<?php echo esc_attr($author->getBirthDate()?->format('Y-m-d') ?? ''); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="status">Statut</label></th>
                        <td>
                            <select id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc_attr($status); ?>" <?php selected($author->getStatus()->getValue(), $status); ?>>
                                        <?php echo esc_html((new AuthorStatus($status))->getLabel()); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="specialties">Spécialités</label></th>
                        <td>
                            <input type="text" id="specialties" name="specialties" class="regular-text" value="<?php echo esc_attr(implode(', ', $author->getSpecialties())); ?>" placeholder="Roman, Poésie, Essai">
                            <p class="description">Séparées par des virgules</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">💾 Mettre à jour</button>
                    <a href="admin.php?page=rapha-authors" class="button">⬅️ Retour à la liste</a>
                </p>
            </form>
        </div>
        <?php
    }

    private function handleDelete(int $id): void
    {
        if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'rapha_delete_author_' . $id)) {
            wp_die('Nonce invalide.');
        }

        try {
            $this->deleteAuthor->execute($id);
            $this->setMessage('success', 'Auteur supprimé avec succès.');
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }

        wp_redirect(admin_url('admin.php?page=rapha-authors'));
        exit;
    }

    public function handlePost(): void
    {
        if (!isset($_POST['rapha_author_nonce']) || !wp_verify_nonce($_POST['rapha_author_nonce'], 'rapha_author_action')) {
            return;
        }

        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'add_author') {
                $this->handleAddAuthor();
            } elseif ($action === 'edit_author') {
                $this->handleEditAuthor();
            }
        } catch (Exception $e) {
            $this->setMessage('error', 'Erreur : ' . $e->getMessage());
        }
    }

    private function handleAddAuthor(): void
    {
        $data = new AuthorData();
        $data->firstName = $_POST['first_name'] ?? '';
        $data->lastName = $_POST['last_name'] ?? '';
        $data->middleName = $_POST['middle_name'] ?? '';
        $data->prefix = $_POST['prefix'] ?? '';
        $data->suffix = $_POST['suffix'] ?? '';
        $data->email = $_POST['email'] ?? '';
        $data->phone = $_POST['phone'] ?? '';
        $data->website = $_POST['website'] ?? '';
        $data->biography = $_POST['biography'] ?? '';
        $data->nationality = $_POST['nationality'] ?? '';
        $data->birthDate = $_POST['birth_date'] ?? '';
        $data->status = $_POST['status'] ?? 'pending';
        $data->specialties = array_map('trim', explode(',', $_POST['specialties'] ?? ''));

        $errors = $data->validate();
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }

        $this->createAuthor->execute($data);
        $this->setMessage('success', 'Auteur créé avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-authors'));
        exit;
    }

    private function handleEditAuthor(): void
    {
        $id = (int)($_POST['author_id'] ?? 0);
        if (!$id) {
            throw new Exception('ID de l\'auteur manquant.');
        }

        $data = new AuthorData();
        $data->firstName = $_POST['first_name'] ?? '';
        $data->lastName = $_POST['last_name'] ?? '';
        $data->middleName = $_POST['middle_name'] ?? '';
        $data->prefix = $_POST['prefix'] ?? '';
        $data->suffix = $_POST['suffix'] ?? '';
        $data->email = $_POST['email'] ?? '';
        $data->phone = $_POST['phone'] ?? '';
        $data->website = $_POST['website'] ?? '';
        $data->biography = $_POST['biography'] ?? '';
        $data->nationality = $_POST['nationality'] ?? '';
        $data->birthDate = $_POST['birth_date'] ?? '';
        $data->status = $_POST['status'] ?? 'pending';
        $data->specialties = array_map('trim', explode(',', $_POST['specialties'] ?? ''));

        $this->updateAuthor->execute($id, $data);
        $this->setMessage('success', 'Auteur mis à jour avec succès.');
        
        wp_redirect(admin_url('admin.php?page=rapha-authors'));
        exit;
    }

    private function setMessage(string $type, string $message): void
    {
        set_transient('rapha_admin_message_author', [
            'type' => $type,
            'message' => $message
        ], 30);
    }

    private function showMessages(): void
    {
        $message = get_transient('rapha_admin_message_author');
        if ($message) {
            $class = $message['type'] === 'success' ? 'notice-success' : 'notice-error';
            echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($message['message']) . '</p></div>';
            delete_transient('rapha_admin_message_author');
        }
    }
}