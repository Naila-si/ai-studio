import { useState, useEffect, useRef } from "react";
import axios from "axios";
import {
  Sparkles, Compass, Image, Clock3,
  Settings, Upload, WandSparkles,
  Download, LoaderCircle, Plus,
  PanelLeftClose, Search,
  Camera, X, Check, RefreshCw,
  GraduationCap, BriefcaseBusiness,
  Cpu, Heart, Palette
} from "lucide-react";

import "./App.css";

const API = "http://127.0.0.1:8000/api";

function App() {
  const [page, setPage] = useState("Create");
  const [prompt, setPrompt] = useState("");
  const [enhanced, setEnhanced] = useState("");
  const [loading, setLoading] = useState(false);
  const [analysis, setAnalysis] = useState("");
  const [image, setImage] = useState(null);
  const [preview, setPreview] = useState(null);

  const [images, setImages] = useState([]);

  const [style, setStyle] = useState("Cinematic");
  const [ratio, setRatio] = useState("1:1");

  const [generating, setGenerating] = useState(false);
  const [generatedImage, setGeneratedImage] = useState(null);
  const [generationError, setGenerationError] = useState("");
  const [generationStatus, setGenerationStatus] = useState("");

  const [gallery, setGallery] = useState([]);
  const [search, setSearch] = useState("");
  const [favoritesOnly, setFavoritesOnly] = useState(false);
  const [selectedImage, setSelectedImage] = useState(null);
  const [galleryLoading, setGalleryLoading] = useState(false);

  // Pilihan tema
  const [selectedTheme, setSelectedTheme] = useState(null);

  // Foto pengguna
  const [photoFile, setPhotoFile] = useState(null);
  const [photoPreview, setPhotoPreview] = useState(null);

  // Kamera
  const [cameraOpen, setCameraOpen] = useState(false);

  const videoRef = useRef(null);
  const streamRef = useRef(null);

  // Proses photobooth
  const [photoGenerating, setPhotoGenerating] = useState(false);
  const [photoStatus, setPhotoStatus] = useState("");
  const [photoError, setPhotoError] = useState("");
  const [photoboothResult, setPhotoboothResult] = useState(null);

  const photoboothThemes = [
    {
      key: "graduation",
      name: "Wisuda",
      description: "Studio Graduation Portrait",
      icon: GraduationCap,
      color: "purple",
    },
    {
      key: "corporate",
      name: "Professional",
      description: "Corporate & LinkedIn Headshot",
      icon: BriefcaseBusiness,
      color: "blue",
    },
    {
      key: "cyberpunk",
      name: "Cyberpunk",
      description: "Futuristic Neon Portrait",
      icon: Cpu,
      color: "pink",
    },
    {
      key: "wedding",
      name: "Prewedding",
      description: "Romantic Wedding Aesthetic",
      icon: Heart,
      color: "rose",
    },
    {
      key: "anime",
      name: "Anime",
      description: "Anime Inspired Illustration",
      icon: Palette,
      color: "violet",
    },
    {
      key: "yearbook",
      name: "Yearbook 90s",
      description: "Retro School Portrait",
      icon: Clock3,
      color: "amber",
    },
  ];

  const enhancePrompt = async () => {
    if (!prompt.trim()) {
      alert("Masukkan prompt terlebih dahulu!");
      return;
    }

    try {
      setLoading(true);

      const response = await axios.post(
        `${API}/ai/enhance-prompt`,
        { prompt }
      );

      setEnhanced(response.data.enhanced_prompt);

    } catch (error) {
      alert(
        error.response?.data?.message ||
        "Tidak dapat terhubung ke AI."
      );
    } finally {
      setLoading(false);
    }
  };

  const analyzeImage = async () => {
    if (!image) return;

    const formData = new FormData();
    formData.append("image", image);

    try {
      setLoading(true);

      const response = await axios.post(
        `${API}/ai/analyze-image`,
        formData
      );

      setAnalysis(response.data.analysis);

    } catch (error) {
      alert(
        error.response?.data?.message ||
        "Gagal menganalisis gambar."
      );
    } finally {
      setLoading(false);
    }
  };

  const selectImage = (file) => {
    if (!file) return;

    setImage(file);
    setPreview(URL.createObjectURL(file));
    setAnalysis("");
  };

  const downloadImage = async (src, name) => {
    try {
      const response = await axios.get(src, {
        responseType: "blob",
      });

      const url = URL.createObjectURL(response.data);

      const link = document.createElement("a");
      link.href = url;
      link.download = name || "nova-ai-image.png";

      document.body.appendChild(link);
      link.click();
      link.remove();

      URL.revokeObjectURL(url);

    } catch (error) {
      alert("Gagal mengunduh gambar.");
    }
  };

  const downloadStoredImage = async (id) => {
    try {
      const response = await axios.get(
        `${API}/images/${id}/download`,
        { responseType: "blob" }
      );

      const url = URL.createObjectURL(response.data);
      const link = document.createElement("a");

      link.href = url;
      link.download = `nova-ai-${id}.png`;

      document.body.appendChild(link);
      link.click();
      link.remove();

      URL.revokeObjectURL(url);
    } catch (error) {
      alert("Gagal mengunduh gambar.");
    }
  };

  const generateImage = async () => {
    const finalPrompt = enhanced || prompt;

    if (!finalPrompt.trim()) {
      alert("Masukkan prompt terlebih dahulu!");
      return;
    }

    try {
      setGenerating(true);
      setGeneratedImage(null);
      setGenerationError("");
      setGenerationStatus("Mengirim permintaan ke ComfyUI...");

      // Menentukan ukuran gambar
      let width = 512;
      let height = 512;

      if (ratio === "16:9") {
        width = 768;
        height = 432;
      } else if (ratio === "9:16") {
        width = 432;
        height = 768;
      } else if (ratio === "4:3") {
        width = 512;
        height = 384;
      }

      // Menambahkan gaya visual ke prompt
      const styledPrompt =
        `${finalPrompt}, ${style.toLowerCase()} style, high quality, detailed`;

      // Mengirim permintaan ke Laravel
      const response = await axios.post(
        `${API}/image/generate`,
        {
          prompt: styledPrompt,
          negative_prompt:
            "blurry, low quality, distorted, deformed, bad anatomy",
          width,
          height,
          style,
        }
      );

      const promptId = response.data.prompt_id;

      if (!promptId) {
        throw new Error("ComfyUI tidak memberikan prompt ID.");
      }

      setGenerationStatus("AI sedang membuat gambar...");

      // Memeriksa status ComfyUI setiap 2 detik
      const pollStatus = async () => {
        try {
          const result = await axios.get(
            `${API}/image/status/${promptId}`
          );

          if (result.data.status === "completed") {
            const imageUrl = result.data.image.image_url;

            setGeneratedImage(imageUrl);

            setGenerationStatus("Gambar berhasil dibuat dan disimpan!");

            setGenerating(false);

            fetchImages();

            return;
          }

          if (result.data.status === "failed") {
            throw new Error("Generasi gambar gagal.");
          }

          setTimeout(pollStatus, 2000);

        } catch (error) {
          setGenerationError(
            "Gagal memeriksa status generasi gambar."
          );
          setGenerating(false);
        }
      };

      pollStatus();

    } catch (error) {
      setGenerationError(
        error.response?.data?.message ||
        error.message ||
        "Gagal membuat gambar."
      );

      setGenerating(false);
    }
  };

  const fetchImages = async () => {
    try {
      setGalleryLoading(true);

      const scope = page === "History" ? "history" : "gallery";

      const response = await axios.get(`${API}/images`, {
        params: {
          scope,
          q: search || undefined,
          favorites: favoritesOnly ? 1 : undefined,
        },
      });

      setGallery(response.data.data.data);

    } catch (error) {
      console.error("Gagal mengambil gambar:", error);
    } finally {
      setGalleryLoading(false);
    }
  };

  useEffect(() => {
    if (page === "My Images" || page === "History") {
      fetchImages();
    }
  }, [page, search, favoritesOnly]);

  useEffect(() => {
    if (cameraOpen && videoRef.current && streamRef.current) {
      videoRef.current.srcObject = streamRef.current;
      videoRef.current.play().catch(console.error);
    }
  }, [cameraOpen]);

  useEffect(() => {
    return () => {
      if (streamRef.current) {
        streamRef.current.getTracks().forEach((track) => {
          track.stop();
        });
      }

      if (photoPreview) {
        URL.revokeObjectURL(photoPreview);
      }
    };
  }, []);

  const toggleFavorite = async (id) => {
    try {
      await axios.patch(`${API}/images/${id}/favorite`);

      fetchImages();

    } catch (error) {
      alert("Gagal mengubah favorit.");
    }
  };

  const deleteImage = async (id) => {
    const confirmed = window.confirm(
      "Apakah kamu yakin ingin menghapus gambar ini?"
    );

    if (!confirmed) return;

    try {
      await axios.delete(`${API}/images/${id}`);

      setSelectedImage(null);
      fetchImages();

    } catch (error) {
      alert("Gagal menghapus gambar.");
    }
  };

  const handlePhotoUpload = (event) => {
    const file = event.target.files?.[0];

    if (!file) return;

    if (!file.type.startsWith("image/")) {
      setPhotoError("File harus berupa gambar.");
      return;
    }

    if (file.size > 10 * 1024 * 1024) {
      setPhotoError("Ukuran foto maksimal 10 MB.");
      return;
    }

    if (photoPreview) {
      URL.revokeObjectURL(photoPreview);
    }

    setPhotoFile(file);
    setPhotoPreview(URL.createObjectURL(file));

    setPhotoError("");
    setPhotoboothResult(null);
  };

  const openCamera = async () => {
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: {
          facingMode: "user",
          width: { ideal: 1280 },
          height: { ideal: 720 },
        },
        audio: false,
      });

      streamRef.current = stream;
      setCameraOpen(true);

    } catch (error) {
      setPhotoError(
        "Tidak dapat membuka kamera. Periksa izin kamera browser."
      );
    }
  };

  const stopCamera = () => {
    if (streamRef.current) {
      streamRef.current.getTracks().forEach((track) => {
        track.stop();
      });

      streamRef.current = null;
    }

    setCameraOpen(false);
  };

  const capturePhoto = () => {
    const video = videoRef.current;

    if (!video || !video.videoWidth) return;

    const canvas = document.createElement("canvas");

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    const context = canvas.getContext("2d");

    context.drawImage(
      video,
      0,
      0,
      canvas.width,
      canvas.height
    );

    canvas.toBlob((blob) => {
      if (!blob) return;

      const file = new File(
        [blob],
        `nova-photobooth-${Date.now()}.jpg`,
        { type: "image/jpeg" }
      );

      if (photoPreview) {
        URL.revokeObjectURL(photoPreview);
      }

      setPhotoFile(file);
      setPhotoPreview(URL.createObjectURL(file));

      setPhotoError("");
      setPhotoboothResult(null);

      stopCamera();

    }, "image/jpeg", 0.92);
  };


  const generatePhotobooth = async () => {
    if (!selectedTheme) {
      setPhotoError("Pilih tema terlebih dahulu.");
      return;
    }

    if (!photoFile) {
      setPhotoError("Upload atau ambil foto terlebih dahulu.");
      return;
    }

    try {
      setPhotoGenerating(true);
      setPhotoError("");
      setPhotoboothResult(null);

      setPhotoStatus("Mengunggah foto ke NOVA...");

      const formData = new FormData();

      formData.append("theme", selectedTheme);
      formData.append("photo", photoFile);

      // Kirim foto dan tema ke Laravel
      const response = await axios.post(
        `${API}/photobooth/generate`,
        formData,
        {
          headers: {
            "Content-Type": "multipart/form-data",
          },
        }
      );

      const promptId = response.data.prompt_id;

      if (!promptId) {
        throw new Error("Prompt ID tidak ditemukan.");
      }

      setPhotoStatus("AI sedang mengubah foto kamu...");

      // Polling status ComfyUI
      let attempts = 0;
      const maxAttempts = 180;

      const pollStatus = async () => {
        try {
          attempts++;

          if (attempts > maxAttempts) {
            throw new Error("Waktu generasi gambar terlalu lama.");
          }

          const result = await axios.get(
            `${API}/photobooth/status/${promptId}`
          );

          if (result.data.status === "completed") {
            const image = result.data.image;

            setPhotoboothResult(image);
            setPhotoStatus("Foto berhasil dibuat!");

            setPhotoGenerating(false);

            await fetchImages();

            return;
          }

          if (result.data.status === "failed") {
            throw new Error("Generasi foto gagal.");
          }

          setTimeout(pollStatus, 2000);

        } catch (error) {
          setPhotoError(
            error.response?.data?.message ||
            error.message ||
            "Terjadi kesalahan saat membuat foto."
          );

          setPhotoGenerating(false);
        }
      };

      pollStatus();

    } catch (error) {
      setPhotoError(
        error.response?.data?.message ||
        error.message ||
        "Gagal memulai AI Photobooth."
      );

      setPhotoGenerating(false);
    }
  };

  const navigation = [
    { name: "Explore", icon: Compass },
    { name: "AI Photobooth", icon: Camera },
    { name: "Create", icon: Sparkles },
    { name: "My Images", icon: Image },
    { name: "History", icon: Clock3 },
  ];

  return (
    <div className="app">

      <aside className="sidebar">
        <div className="brand">
          <div className="brand-icon">
            <Sparkles size={23} />
          </div>
          <span>NOVA AI</span>
        </div>

        <p className="menu-label">WORKSPACE</p>

        {navigation.map((item) => (
          <button
            key={item.name}
            className={`nav-item ${
              page === item.name ? "active" : ""
            }`}
            onClick={() => setPage(item.name)}
          >
            <item.icon size={19} />
            {item.name}
          </button>
        ))}

        <div className="sidebar-bottom">
          <div className="user-card">
            <div className="avatar">N</div>
            <div>
              <strong>My Workspace</strong>
              <small>Local AI Studio</small>
            </div>
          </div>
        </div>
      </aside>

      <main className="main">

        <header className="topbar">
          <div>
            <span className="breadcrumb">NOVA AI</span>
            <span className="slash">/</span>
            <strong>{page}</strong>
          </div>

          <button className="settings-button">
            <Settings size={17} />
            Settings
          </button>
        </header>

        {page === "Create" && (
          <section className="create-page">

            <div className="page-heading">
              <span className="eyebrow">
                <Sparkles size={14} /> AI CREATIVE STUDIO
              </span>

              <h1>Create something <span>amazing.</span></h1>

              <p>
                Turn your imagination into stunning visuals
                with local AI.
              </p>
            </div>

            <div className="workspace">

              <div className="generator-panel">

                <div className="section-title">
                  <WandSparkles size={19} />
                  <strong>Image Generator</strong>
                </div>

                <label>Describe your imagination</label>

                <textarea
                  value={prompt}
                  onChange={(e) => setPrompt(e.target.value)}
                  placeholder="A beautiful futuristic city floating above the clouds, cinematic lighting, highly detailed..."
                  rows={6}
                />

                <div className="prompt-footer">
                  <span>{prompt.length} / 3000</span>

                  <button
                    className="enhance-button"
                    onClick={enhancePrompt}
                    disabled={loading}
                  >
                    {loading
                      ? <LoaderCircle className="spin" size={16} />
                      : <Sparkles size={16} />
                    }
                    Enhance Prompt
                  </button>
                </div>

                {enhanced && (
                  <div className="enhanced-box">
                    <strong>
                      <Sparkles size={15} /> AI Enhanced Prompt
                    </strong>

                    <p>{enhanced}</p>

                    <button
                      onClick={() => setPrompt(enhanced)}
                    >
                      Use this prompt
                    </button>
                  </div>
                )}

                <div className="divider" />

                <label>Visual Style</label>

                <select
                  value={style}
                  onChange={(e) => setStyle(e.target.value)}
                >
                  <option>Cinematic</option>
                  <option>Realistic</option>
                  <option>Anime</option>
                  <option>Digital Art</option>
                  <option>Fantasy</option>
                  <option>3D Render</option>
                </select>

                <label>Image Ratio</label>

                <div className="ratio-options">
                  {["1:1", "16:9", "9:16", "4:3"].map((item) => (
                    <button
                      key={item}
                      onClick={() => setRatio(item)}
                      className={ratio === item ? "selected" : ""}
                    >
                      {item}
                    </button>
                  ))}
                </div>

                <div className="divider" />

                <label>Reference Image</label>

                <label className="upload-area">
                  <Upload size={24} />
                  <strong>Upload an image</strong>
                  <small>PNG, JPG, WEBP · Max 5 MB</small>

                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    onChange={(e) => selectImage(e.target.files[0])}
                    hidden
                  />
                </label>

                {preview && (
                  <div className="reference-preview">
                    <img src={preview} alt="Reference" />

                    <button onClick={analyzeImage}>
                      {loading ? "Analyzing..." : "Analyze with Qwen"}
                    </button>
                  </div>
                )}

                {analysis && (
                  <div className="enhanced-box">
                    <strong>Image Analysis</strong>
                    <p>{analysis}</p>
                  </div>
                )}

                
                <button
                  className="generate-button"
                  onClick={generateImage}
                  disabled={generating}
                >
                  {generating ? (
                    <LoaderCircle className="spin" size={19} />
                  ) : (
                    <Sparkles size={19} />
                  )}

                  {generating ? "Generating..." : "Generate Image"}
                </button>

                {generationStatus && (
                  <p className="generation-status">
                    {generationStatus}
                  </p>
                )}

                {generationError && (
                  <p className="generation-error">
                    {generationError}
                  </p>
                )}

              </div>

              <div className="preview-panel">
                  <div className="preview-heading">
                    <strong>Preview</strong>
                    <span>Generation workspace</span>
                  </div>

                  {generatedImage ? (
                    <div className="generated-result">
                      <img
                        src={generatedImage}
                        alt="NOVA AI generated artwork"
                      />

                      <div className="result-actions">
                        <button
                          onClick={() =>
                            downloadImage(generatedImage, "nova-ai-artwork.png")
                          }
                        >
                          <Download size={16} />
                          Download Image
                        </button>
                      </div>
                    </div>
                  ) : (
                    <div className="empty-preview">
                      <div className="empty-icon">
                        {generating ? (
                          <LoaderCircle className="spin" size={37} />
                        ) : (
                          <Image size={37} />
                        )}
                      </div>

                      <h3>
                        {generating
                          ? "Creating your artwork..."
                          : "Your canvas awaits"}
                      </h3>

                      <p>
                        {generating
                          ? "Stable Diffusion is generating your image. Please wait."
                          : "Enter a prompt and generate your first AI artwork."}
                      </p>
                    </div>
                  )}

                  <div className="preview-info">
                    <div>
                      <small>MODEL</small>
                      <strong>Stable Diffusion 1.5</strong>
                    </div>

                    <div>
                      <small>ASSISTANT</small>
                      <strong>Qwen2.5 VL 7B</strong>
                    </div>
                  </div>
                </div>

            </div>
          </section>
        )}

        {page === "Explore" && (
          <section className="simple-page">
            <h1>Explore</h1>
            <p>Discover your creative possibilities.</p>
            <div className="empty-preview">
              <Compass size={40} />
              <h3>Explore AI creations</h3>
              <p>Your discovery gallery is coming soon.</p>
            </div>
          </section>
        )}
        
        {page === "My Images" && (
          <section className="simple-page">

            <div className="gallery-heading">
              <div>
                <h1>My Images</h1>
                <p>Your personal AI artwork collection.</p>
              </div>

              <button
                className="favorite-filter"
                onClick={() => setFavoritesOnly(!favoritesOnly)}
              >
                {favoritesOnly ? "★ Favorites" : "☆ All Images"}
              </button>
            </div>

            <div className="gallery-search">
              <Search size={18} />

              <input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search your images..."
              />
            </div>

            {galleryLoading ? (
              <div className="gallery-empty">
                <LoaderCircle className="spin" size={30} />
                <p>Loading images...</p>
              </div>
            ) : gallery.length === 0 ? (
              <div className="gallery-empty">
                <Image size={42} />
                <h3>No images found</h3>
                <p>Your saved AI artworks will appear here.</p>
              </div>
            ) : (
              <div className="gallery-grid">
                {gallery.map((item) => (
                  <div className="gallery-card" key={item.id}>

                    <img
                      src={item.image_url}
                      alt={item.prompt}
                      onClick={() => setSelectedImage(item)}
                    />

                    <div className="gallery-card-info">
                      <p>{item.prompt}</p>

                      <div className="gallery-card-actions">
                        <button
                          onClick={() => toggleFavorite(item.id)}
                          title="Favorite"
                        >
                          {item.is_favorite ? "★" : "☆"}
                        </button>

                        <button
                          onClick={() => downloadStoredImage(item.id)}
                          title="Download"
                        >
                          <Download size={16} />
                        </button>

                        <button
                          onClick={() => deleteImage(item.id)}
                          title="Delete"
                        >
                          <span>Delete</span>
                        </button>
                      </div>
                    </div>

                  </div>
                ))}
              </div>
            )}

          </section>
        )}
        
        {page === "History" && (
          <section className="simple-page">

            <div className="gallery-heading">
              <div>
                <h1>Generation History</h1>
                <p>Track all your AI image generation activity.</p>
              </div>
            </div>

            <div className="gallery-search">
              <Search size={18} />

              <input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search generation history..."
              />
            </div>

            {galleryLoading ? (
              <div className="gallery-empty">
                <LoaderCircle className="spin" size={30} />
                <p>Loading history...</p>
              </div>
            ) : gallery.length === 0 ? (
              <div className="gallery-empty">
                <Clock3 size={42} />
                <h3>No generation history</h3>
                <p>Your generation activity will appear here.</p>
              </div>
            ) : (
              <div className="history-list">

                {gallery.map((item) => (
                  <div className="history-item" key={item.id}>

                    {item.image_url ? (
                      <img
                        src={item.image_url}
                        alt={item.prompt}
                        onClick={() => setSelectedImage(item)}
                      />
                    ) : (
                      <div className="history-placeholder">
                        <LoaderCircle size={22} />
                      </div>
                    )}

                    <div className="history-info">
                      <strong>
                        {item.prompt.substring(0, 100)}
                      </strong>

                      <span>{item.model}</span>

                      <small>
                        {item.width} × {item.height}
                        {" · "}
                        {new Date(item.created_at).toLocaleString("id-ID")}
                      </small>

                      <span className={`status-${item.status}`}>
                        {item.status}
                      </span>
                    </div>

                    <button
                      onClick={() => deleteImage(item.id)}
                    >
                      Delete
                    </button>

                  </div>
                ))}

              </div>
            )}

          </section>
        )}

        {selectedImage && (
          <div
            className="detail-overlay"
            onClick={() => setSelectedImage(null)}
          >
            <div
              className="detail-modal"
              onClick={(e) => e.stopPropagation()}
            >
              <button
                className="detail-close"
                onClick={() => setSelectedImage(null)}
              >
                ×
              </button>

              <div className="detail-image">
                <img
                  src={selectedImage.image_url}
                  alt={selectedImage.prompt}
                />
              </div>

              <div className="detail-content">
                <span className="eyebrow">IMAGE DETAILS</span>

                <h2>Artwork Information</h2>

                <label>Prompt</label>
                <p>{selectedImage.prompt}</p>

                <label>Model</label>
                <p>{selectedImage.model}</p>

                <label>Visual Style</label>
                <p>{selectedImage.style || "-"}</p>

                <label>Image Dimensions</label>
                <p>
                  {selectedImage.width} × {selectedImage.height}
                </p>

                <label>Seed</label>
                <p>{selectedImage.seed}</p>

                <label>Created At</label>
                <p>
                  {new Date(selectedImage.created_at).toLocaleString("id-ID")}
                </p>

                <div className="detail-actions">
                  <button
                    onClick={() => downloadStoredImage(selectedImage.id)}
                  >
                    <Download size={16} /> Download
                  </button>

                  <button
                    onClick={() => toggleFavorite(selectedImage.id)}
                  >
                    {selectedImage.is_favorite ? "★ Favorited" : "☆ Favorite"}
                  </button>
                </div>

              </div>
            </div>
          </div>
        )}

        {page === "AI Photobooth" && (
          <section className="photobooth-page">

            {/* HEADER */}
            <div className="photobooth-header">
              <div>
                <span className="eyebrow">NOVA AI CREATIVE STUDIO</span>
                <h1>AI Photobooth</h1>
                <p>
                  Choose your favorite theme and let AI transform your photo.
                </p>
              </div>

              <div className="photobooth-header-icon">
                <Camera size={28} />
              </div>
            </div>

            {/* STEP 1: THEMES */}
            <div className="photobooth-section">
              <div className="section-title">
                <div>
                  <span>STEP 01</span>
                  <h2>Choose Your Theme</h2>
                  <p>Select a style for your portrait.</p>
                </div>
              </div>

              <div className="theme-grid">
                {photoboothThemes.map((theme) => {
                  const ThemeIcon = theme.icon;

                  return (
                    <button
                      key={theme.key}
                      className={`theme-card ${
                        selectedTheme === theme.key ? "active" : ""
                      }`}
                      onClick={() => {
                        setSelectedTheme(theme.key);
                        setPhotoboothResult(null);
                        setPhotoError("");
                      }}
                    >
                      <div className={`theme-icon ${theme.color}`}>
                        <ThemeIcon size={25} />
                      </div>

                      <div className="theme-card-info">
                        <strong>{theme.name}</strong>
                        <span>{theme.description}</span>
                      </div>

                      {selectedTheme === theme.key && (
                        <div className="theme-selected">
                          <Check size={15} />
                        </div>
                      )}
                    </button>
                  );
                })}
              </div>
            </div>

            {/* STEP 2: UPLOAD PHOTO */}
            <div className="photobooth-section">
              <div className="section-title">
                <div>
                  <span>STEP 02</span>
                  <h2>Upload Your Photo</h2>
                  <p>Upload an image or capture a photo using your camera.</p>
                </div>
              </div>

              <div className="photo-input-panel">

                {cameraOpen ? (
                  <div className="camera-container">
                    <video
                      ref={videoRef}
                      autoPlay
                      playsInline
                      muted
                    />

                    <div className="camera-actions">
                      <button onClick={stopCamera}>
                        <X size={17} /> Close Camera
                      </button>

                      <button
                        className="capture-button"
                        onClick={capturePhoto}
                      >
                        <Camera size={18} /> Capture Photo
                      </button>
                    </div>
                  </div>
                ) : photoPreview ? (
                  <div className="photo-preview-container">
                    <img
                      src={photoPreview}
                      alt="Selected photobooth photo"
                    />

                    <div className="photo-preview-actions">
                      <button
                        onClick={() => {
                          setPhotoFile(null);
                          setPhotoPreview(null);
                          setPhotoboothResult(null);
                        }}
                      >
                        <RefreshCw size={16} /> Change Photo
                      </button>
                    </div>
                  </div>
                ) : (
                  <div className="photo-upload-empty">
                    <div className="upload-icon">
                      <Upload size={32} />
                    </div>

                    <h3>Upload your portrait</h3>

                    <p>
                      Choose a photo from your device or open your webcam.
                    </p>

                    <div className="upload-buttons">

                      <label className="upload-button">
                        <Upload size={17} />
                        Upload Photo

                        <input
                          type="file"
                          accept="image/jpeg,image/png,image/webp"
                          hidden
                          onChange={handlePhotoUpload}
                        />
                      </label>

                      <button
                        className="camera-button"
                        onClick={openCamera}
                      >
                        <Camera size={17} />
                        Take Photo
                      </button>

                    </div>

                    <small>JPG, PNG, WEBP · Maximum 10 MB</small>
                  </div>
                )}

              </div>
            </div>

            {/* ERROR */}
            {photoError && (
              <div className="photobooth-error">
                {photoError}
              </div>
            )}

            {/* GENERATE BUTTON */}
            <div className="photobooth-generate">

              <button
                className="photobooth-generate-button"
                onClick={generatePhotobooth}
                disabled={
                  !selectedTheme ||
                  !photoFile ||
                  photoGenerating
                }
              >
                {photoGenerating ? (
                  <LoaderCircle className="spin" size={19} />
                ) : (
                  <Sparkles size={19} />
                )}

                {photoGenerating
                  ? "Generating Your Photo..."
                  : "Generate Foto Tema"}
              </button>

              {photoGenerating && (
                <p>{photoStatus}</p>
              )}

            </div>

            {/* RESULT */}
            {photoboothResult && (
              <div className="photobooth-result">

                <div className="result-heading">
                  <div>
                    <span className="eyebrow">GENERATION COMPLETE</span>
                    <h2>Your New Portrait</h2>
                    <p>{photoStatus}</p>
                  </div>

                  <Check size={25} />
                </div>

                <div className="photobooth-result-image">
                  <img
                    src={photoboothResult.image_url}
                    alt="NOVA AI Photobooth result"
                  />
                </div>

                <div className="photobooth-result-actions">

                  <button
                    onClick={() =>
                      downloadStoredImage(photoboothResult.id)
                    }
                  >
                    <Download size={17} />
                    Download Photo
                  </button>

                  <button
                    onClick={() => {
                      setPage("My Images");
                      setPhotoboothResult(null);
                    }}
                  >
                    <Image size={17} />
                    View My Images
                  </button>

                </div>

              </div>
            )}

          </section>
        )}

      </main>
    </div>
  );
}

export default App;
