<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Models\Skill;
use App\Models\Certification;
use App\Models\Experience;
use App\Models\Publication;

class ProfileController extends Controller
{
    /**
     * Get the authenticated user's profile with all relationships.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['profile.skills', 'profile.experiences', 'profile.publications', 'profile.certifications']);
        return response()->json($user);
    }

    /**
     * Get a public profile by ID.
     */
    public function publicShow(User $user): JsonResponse
    {
        $user->load(['profile.skills', 'profile.experiences', 'profile.publications', 'profile.certifications']);
        return response()->json($user);
    }

    /**
     * Update basic profile information and photo.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;
        
        $validated = $request->validate([
            'first_name' => 'string|max:255',
            'last_name' => 'string|max:255',
            'biography' => 'nullable|string',
            'institution' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048', // 2MB max
            'linkedin_url' => 'nullable|url',
            'github_url' => 'nullable|url',
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('profiles', 'public');
            $profile->update(['photo_url' => $path]);
        }

        $user->update([
            'first_name' => $validated['first_name'] ?? $user->first_name,
            'last_name' => $validated['last_name'] ?? $user->last_name,
        ]);

        $profile->update([
            'biography' => $validated['biography'] ?? $profile->biography,
            'institution' => $validated['institution'] ?? $profile->institution,
            'linkedin_url' => $validated['linkedin_url'] ?? $profile->linkedin_url,
            'github_url' => $validated['github_url'] ?? $profile->github_url,
        ]);

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => $user->load('profile')
        ]);
    }

    // --- Skills ---
    public function addSkill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'level' => 'required|string|in:BEGINNER,INTERMEDIATE,ADVANCED,EXPERT,Beginner,Intermediate,Advanced,Expert',
        ]);

        $skill = $request->user()->profile->skills()->create($validated);
        return response()->json($skill, 201);
    }

    public function removeSkill(Skill $skill): JsonResponse
    {
        if ($skill->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);
        $skill->delete();
        return response()->json(['message' => 'Compétence supprimée.']);
    }

    // --- Experiences ---
    public function addExperience(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'organization' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'is_current' => 'boolean',
            'type' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $experience = $request->user()->profile->experiences()->create($validated);
        return response()->json($experience, 201);
    }

    public function removeExperience(Experience $experience): JsonResponse
    {
        if ($experience->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);
        $experience->delete();
        return response()->json(['message' => 'Expérience supprimée.']);
    }

    public function updateExperience(Request $request, Experience $experience): JsonResponse
    {
        if ($experience->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'organization' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'type' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $experience->update($validated);
        return response()->json($experience);
    }

    // --- Publications ---
    public function addPublication(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'journal' => 'nullable|string|max:255',
            'published_at' => 'nullable|date',
            'url' => 'nullable|url',
        ]);

        $publication = $request->user()->profile->publications()->create($validated);
        return response()->json($publication, 201);
    }

    public function removePublication(Publication $publication): JsonResponse
    {
        if ($publication->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);
        $publication->delete();
        return response()->json(['message' => 'Publication supprimée.']);
    }

    // --- Certifications ---
    public function addCertification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'organization' => 'required|string|max:255',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'credential_url' => 'nullable|url',
        ]);

        $certification = $request->user()->profile->certifications()->create([
            'title' => $validated['title'],
            'issuing_organization' => $validated['organization'],
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
            'credential_url' => $validated['credential_url'],
        ]);
        return response()->json($certification, 201);
    }

    public function updateCertification(Request $request, Certification $certification): JsonResponse
    {
        if ($certification->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'organization' => 'required|string|max:255',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'credential_url' => 'nullable|url',
        ]);

        $certification->update([
            'title' => $validated['title'],
            'issuing_organization' => $validated['organization'],
            'issue_date' => $validated['issue_date'],
            'expiry_date' => $validated['expiry_date'],
            'credential_url' => $validated['credential_url'],
        ]);
        return response()->json($certification);
    }

    public function removeCertification(Certification $certification): JsonResponse
    {
        if ($certification->profile->user_id !== auth()->id()) return response()->json(['message' => 'Non autorisé'], 403);
        $certification->delete();
        return response()->json(['message' => 'Certification supprimée.']);
    }

    /**
     * Generate an AI biography based on user profile data.
     */
    public function generateAiBiography(Request $request): JsonResponse
    {
        $user = $request->user()->load(['profile.skills', 'profile.experiences', 'profile.certifications']);
        
        $skills = $user->profile->skills->pluck('name')->filter()->unique()->implode(', ');
        $experiences = $user->profile->experiences->map(fn($e) => "{$e->title} chez {$e->organization}")->filter()->implode(', ');
        $certs = $user->profile->certifications->pluck('title')->filter()->implode(', ');

        // Specific instructions based on role
        $roleInstruction = "";
        switch (strtoupper($user->role)) {
            case 'STUDENT':
                $roleInstruction = "En tant qu'étudiant, mets l'accent sur ma soif d'apprendre, mes projets académiques récents et mes ambitions professionnelles futures.";
                break;
            case 'RESEARCHER':
                $roleInstruction = "En tant que chercheur, souligne mon expertise scientifique, mes contributions à l'innovation et ma volonté de collaborer sur des projets de recherche complexes.";
                break;
            case 'TEACHER':
            case 'PROFESSOR':
                $roleInstruction = "En tant qu'enseignant, mets en avant ma passion pour la transmission du savoir, mon leadership académique et mon engagement envers la réussite des étudiants.";
                break;
            default:
                $roleInstruction = "Mets en avant mon profil professionnel et mon engagement au sein de la communauté académique.";
        }

        $prompt = "En tant qu'expert en personal branding académique, rédige ma biographie professionnelle pour Nexux.
        
        MES DONNÉES :
        - Mon Rôle : {$user->role}
        " . ($skills ? "- Mes Compétences : {$skills}" : "") . "
        " . ($experiences ? "- Mon Parcours : {$experiences}" : "") . "
        " . ($certs ? "- Mes Certifications : {$certs}" : "") . "

        DIRECTIVES SPÉCIFIQUES :
        {$roleInstruction}

        RÈGLES DE RÉDACTION :
        1. Utilise impérativement la PREMIÈRE PERSONNE ('Je').
        2. Ton : Prestigieux et inspirant.
        3. EXCLUSION : Si une donnée (Compétences, Parcours ou Certifs) est manquante, ne l'invente pas et n'en parle pas.
        4. Format : 3 à 5 phrases maximum. Commence directement.";

        $apiKey = env('OPENROUTER_API_KEY') ?? env('OPENAI_API_KEY');
        
        if (!$apiKey) {
            $bioParts = [];
            $bioParts[] = "En tant que {$user->role}, je m'investis avec passion dans l'écosystème académique de Nexux.";
            if ($skills) $bioParts[] = "Ma maîtrise de technologies telles que {$skills} me permet d'aborder des problématiques complexes avec une approche innovante.";
            if ($experiences) $bioParts[] = "Mon parcours, enrichi par mes expériences chez {$experiences}, a forgé ma rigueur et ma vision professionnelle.";
            if ($certs) $bioParts[] = "Fort de mes certifications en {$certs}, je poursuis ma quête d'excellence et de partage de connaissances.";
            
            return response()->json([
                'message' => 'Clé API non configurée. Mode démonstration actif.',
                'mock_mode' => true,
                'biography' => implode(' ', $bioParts)
            ], 200);
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => 'http://localhost:5173', 
                    'X-Title' => 'mini_linkdin',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(60)
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model' => 'openai/gpt-3.5-turbo',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Tu es un expert en branding académique d\'élite. Tu rédiges des biographies à la PREMIÈRE PERSONNE (Je). Tu es concis, prestigieux et tu n\'utilises que les faits fournis.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'Erreur inconnue';
                return response()->json(['message' => 'Erreur OpenRouter: ' . $errorMessage], 500);
            }

            $bio = $response->json('choices.0.message.content');
            return response()->json(['biography' => trim($bio)]);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur de connexion à l\'IA: ' . $e->getMessage()], 500);
        }
    }
}
