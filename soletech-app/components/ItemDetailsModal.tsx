"use client";

import { useState, useEffect } from "react";
import {
  Modal,
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  Image,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { SafeAreaView } from "react-native-safe-area-context";

type WholesaleTier = {
  min_quantity: number;
  max_quantity: number;
  wholesale_discount: number;
};

type Item = {
  id: string | number;
  name: string;
  description?: string;
  material?: string;
  category?: string;
  type?: string;
  price: string | number;
  sale?: string | number;
  stock?: number;
  status?: string;
  images?: string[] | string; // can be stringified JSON from API
  colors?: string[];
  sizes?: string[];
  wholesale_tiers?: WholesaleTier[];
};

// Color map
const COLOR_MAP: Record<string, string> = {
  Black: "#000000",
  Grey: "#DCDCDC",
  White: "#FFFFFF",
  Green: "#10B981",
  Yellow: "#f1e421",
  Orange: "#ee9b1e",
  Khaki: "#c4b388",
  Beige: "#EBCB90",
  Brown: "#654320",
  Mahogany: "#592309",
  Purple: "#8B5CF6",
  Pink: "#EC4899",
  Blue: "#3B82F6",
  Navy: "#123458",
  Red: "#E62727",
  Maroon: "#660B05",
};

const getColorHex = (name: string) => COLOR_MAP[name] || "#ccc";

// Backend base URL
const BASE_URL = "http://192.168.1.10:8000/LOGIN/SellerCodes/";

// Convert backend image path or stringified array to array
const parseImages = (images: string | string[]) => {
  if (!images) return [];
  if (Array.isArray(images)) return images;
  try {
    return JSON.parse(images);
  } catch {
    return [images];
  }
};

// Prepend BASE_URL and fix slashes
const getFullImageUrl = (filename: string) => {
  if (!filename) return "";
  if (filename.startsWith("http")) return filename;
  return `${BASE_URL}${filename.replace(/\\/g, "/").replace(/^\/+/, "")}`;
};

// Props
type ItemDetailsModalProps = {
  visible: boolean;
  item: Item | null;
  onClose: () => void;
  onEdit?: (item: Item) => void;
  onDelete?: (id: string | number) => void;
};

export default function ItemDetailsModal({
  visible,
  item,
  onClose,
  onEdit,
  onDelete,
}: ItemDetailsModalProps) {
  const [currentImageIndex, setCurrentImageIndex] = useState<number>(0);
  const [images, setImages] = useState<string[]>([]);

  // Parse images and prepend URL
  useEffect(() => {
    if (!item) {
      setImages([]);
      setCurrentImageIndex(0);
      return;
    }

    console.log("Raw item.images:", item.images);

    let parsedImages = parseImages(item.images || []);
    console.log("Parsed images:", parsedImages);

    parsedImages = parsedImages
      .map((img: string) => {
        if (!img) return null;
        return getFullImageUrl(img);
      })
      .filter(Boolean) as string[];

    console.log("Expo images:", parsedImages);

    setImages(parsedImages);
    setCurrentImageIndex(0);
  }, [item]);


  if (!item) return null;

  const currentImage = images[currentImageIndex] || null;
  const originalPrice = Number.parseFloat(item.price?.toString() || "0");
  const salePercentage = Number.parseFloat(item.sale?.toString() || "0");
  const finalPrice =
    salePercentage > 0
      ? originalPrice - originalPrice * (salePercentage / 100)
      : originalPrice;

  return (
    <Modal
      visible={visible}
      animationType="slide"
      transparent={false}
      onRequestClose={onClose}
    >
      <SafeAreaView style={styles.container}>
        {/* Header */}
        <View style={styles.header}>
          <TouchableOpacity onPress={onClose}>
            <Ionicons name="chevron-back" size={24} color="#333" />
          </TouchableOpacity>
          <Text style={styles.headerTitle} numberOfLines={1}>
            {item.name}
          </Text>
          <View style={{ width: 24 }} />
        </View>

        <ScrollView style={styles.content} showsVerticalScrollIndicator={false}>
          {/* Image Carousel */}
          <View style={styles.imageSection}>
            <Image
              source={
                currentImage
                  ? { uri: currentImage }
                  : require("../assets/placeholder.png")
              }
              style={styles.mainImage}
              resizeMode="cover"
            />

            {images.length > 1 && (
              <>
                <TouchableOpacity
                  style={[styles.navButton, styles.prevButton]}
                  onPress={() =>
                    setCurrentImageIndex((i) => Math.max(0, i - 1))
                  }
                  disabled={currentImageIndex === 0}
                >
                  <Ionicons name="chevron-back" size={24} color="#fff" />
                </TouchableOpacity>
                <TouchableOpacity
                  style={[styles.navButton, styles.nextButton]}
                  onPress={() =>
                    setCurrentImageIndex((i) =>
                      Math.min(images.length - 1, i + 1)
                    )
                  }
                  disabled={currentImageIndex === images.length - 1}
                >
                  <Ionicons name="chevron-forward" size={24} color="#fff" />
                </TouchableOpacity>

                <ScrollView
                  horizontal
                  showsHorizontalScrollIndicator={false}
                  style={styles.thumbnailsContainer}
                >
                  {images.map((img, idx) => (
                    <TouchableOpacity
                      key={idx}
                      style={[
                        styles.thumbnail,
                        currentImageIndex === idx && styles.activeThumbnail,
                      ]}
                      onPress={() => setCurrentImageIndex(idx)}
                    >
                      <Image
                        source={{ uri: img }}
                        style={styles.thumbnailImage}
                      />
                    </TouchableOpacity>
                  ))}
                </ScrollView>
              </>
            )}
          </View>

          {/* Item Info */}
          <View style={styles.infoSection}>
            <Text style={styles.itemName}>{item.name}</Text>
            <View
              style={[
                styles.statusBadge,
                item.status === "Active"
                  ? styles.activeBadge
                  : styles.inactiveBadge,
              ]}
            >
              <Text style={styles.statusText}>{item.status}</Text>
            </View>

            {/* Price */}
            <View style={styles.priceSection}>
              {salePercentage > 0 ? (
                <>
                  <Text style={styles.salePrice}>₱{Math.round(finalPrice)}</Text>
                  <View style={styles.priceInfo}>
                    <Text style={styles.originalPrice}>
                      ₱{Math.round(originalPrice)}
                    </Text>
                    <Text style={styles.salePercentage}>
                      {Math.round(salePercentage)}% OFF
                    </Text>
                  </View>
                </>
              ) : (
                <Text style={styles.price}>₱{Math.round(originalPrice)}</Text>
              )}
            </View>

            {/* Details Grid */}
            <View style={styles.detailsGrid}>
              <View style={styles.detailItem}>
                <Text style={styles.detailLabel}>Category</Text>
                <Text style={styles.detailValue}>{item.category || "N/A"}</Text>
              </View>
              <View style={styles.detailItem}>
                <Text style={styles.detailLabel}>Type</Text>
                <Text style={styles.detailValue}>{item.type || "N/A"}</Text>
              </View>
              <View style={styles.detailItem}>
                <Text style={styles.detailLabel}>Stock</Text>
                <Text style={styles.detailValue}>{item.stock || 0} pcs</Text>
              </View>
            </View>

            {/* Description */}
            {item.description && (
              <View style={styles.section}>
                <Text style={styles.sectionTitle}>Description</Text>
                <Text style={styles.sectionText}>{item.description}</Text>
              </View>
            )}

            {/* Materials */}
            {item.material && (
              <View style={styles.section}>
                <Text style={styles.sectionTitle}>Materials</Text>
                <Text style={styles.sectionText}>{item.material}</Text>
              </View>
            )}

            {/* Wholesale Tiers */}
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>Wholesale Tier(s)</Text>
              {item.wholesale_tiers && item.wholesale_tiers.length > 0 ? (
                item.wholesale_tiers.map((tier, idx) => (
                  <View key={idx} style={styles.wholesaleTier}>
                    <Text style={styles.wholesaleRange}>
                      {tier.min_quantity} - {tier.max_quantity} items
                    </Text>
                    <Text style={styles.wholesaleDiscount}>
                      {Math.round(tier.wholesale_discount)}% discount
                    </Text>
                  </View>
                ))
              ) : (
                <Text style={styles.sectionText}>No wholesale tiers set</Text>
              )}
            </View>

            {/* Colors */}
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>Colors</Text>
              <View style={styles.colorsDisplay}>
                {(item.colors || []).length > 0 ? (
                  item.colors!.map((color, idx) => (
                    <View key={idx} style={{ alignItems: "center", marginRight: 8 }}>
                      <View
                        style={[
                          styles.colorDisplay,
                          { backgroundColor: getColorHex(color) },
                        ]}
                      />
                      <Text style={{ fontSize: 10, color: "#333", marginTop: 2 }}>
                        {color}
                      </Text>
                    </View>
                  ))
                ) : (
                  <Text style={styles.sectionText}>No colors specified</Text>
                )}
              </View>
            </View>

            {/* Sizes */}
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>Sizes</Text>
              <View style={styles.sizesDisplay}>
                {(item.sizes || []).length > 0 ? (
                  item.sizes!.map((size, idx) => (
                    <View key={idx} style={styles.sizeDisplay}>
                      <Text style={styles.sizeDisplayText}>{size}</Text>
                    </View>
                  ))
                ) : (
                  <Text style={styles.sectionText}>No sizes specified</Text>
                )}
              </View>
            </View>
          </View>
        </ScrollView>

        {/* Actions */}
        <View style={styles.actionButtons}>
          <TouchableOpacity
            style={styles.editButton}
            onPress={() => onEdit?.(item)}
          >
            <Ionicons name="pencil" size={20} color="#D4A574" />
            <Text style={styles.editButtonText}>Edit</Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.deleteButton}
            onPress={() => onDelete?.(item.id)}
          >
            <Ionicons name="trash" size={20} color="#ff6b6b" />
            <Text style={styles.deleteButtonText}>Delete</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    </Modal>
  );
}

// --- Styles (unchanged) ---
const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#f5f5f5" },
  header: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: "#fff",
    borderBottomWidth: 1,
    borderBottomColor: "#eee",
  },
  headerTitle: { fontSize: 18, fontWeight: "600", color: "#333", flex: 1, textAlign: "center" },
  content: { flex: 1 },
  imageSection: { position: "relative", backgroundColor: "#f0f0f0" },
  mainImage: { width: "100%", height: 300 },
  navButton: {
    position: "absolute",
    top: "50%",
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "rgba(0,0,0,0.5)",
    justifyContent: "center",
    alignItems: "center",
  },
  prevButton: { left: 12 },
  nextButton: { right: 12 },
  thumbnailsContainer: { backgroundColor: "#fff", paddingHorizontal: 10, paddingVertical: 8 },
  thumbnail: { width: 60, height: 60, borderRadius: 8, marginRight: 8, borderWidth: 2, borderColor: "transparent", overflow: "hidden" },
  activeThumbnail: { borderColor: "#D4A574" },
  thumbnailImage: { width: "100%", height: "100%" },
  infoSection: { padding: 16 },
  itemName: { fontSize: 20, fontWeight: "700", color: "#333", marginBottom: 8 },
  statusBadge: { alignSelf: "flex-start", paddingHorizontal: 8, paddingVertical: 4, borderRadius: 4, marginBottom: 12 },
  activeBadge: { backgroundColor: "#d4edda" },
  inactiveBadge: { backgroundColor: "#f8d7da" },
  statusText: { fontSize: 12, fontWeight: "600" },
  priceSection: { marginBottom: 16 },
  price: { fontSize: 24, fontWeight: "700", color: "#333" },
  salePrice: { fontSize: 24, fontWeight: "700", color: "#ff6b6b" },
  priceInfo: { flexDirection: "row", gap: 8, alignItems: "center" },
  originalPrice: { fontSize: 14, color: "#999", textDecorationLine: "line-through" },
  salePercentage: { fontSize: 12, fontWeight: "600", color: "#ff6b6b" },
  detailsGrid: { flexDirection: "row", gap: 12, backgroundColor: "#fff", padding: 12, borderRadius: 8, marginBottom: 16 },
  detailItem: { flex: 1 },
  detailLabel: { fontSize: 12, color: "#999" },
  detailValue: { fontSize: 14, fontWeight: "600", color: "#333" },
  section: { backgroundColor: "#fff", padding: 12, borderRadius: 8, marginBottom: 12 },
  sectionTitle: { fontSize: 14, fontWeight: "600", color: "#333", marginBottom: 8 },
  sectionText: { fontSize: 13, color: "#666", lineHeight: 20 },
  wholesaleTier: { flexDirection: "row", justifyContent: "space-between", marginBottom: 4 },
  wholesaleRange: { fontSize: 13, fontWeight: "500", color: "#333" },
  wholesaleDiscount: { fontSize: 13, fontWeight: "600", color: "#D4A574" },
  colorsDisplay: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  colorDisplay: { width: 40, height: 40, borderRadius: 20, borderWidth: 1, borderColor: "#ddd" },
  sizesDisplay: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  sizeDisplay: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 6, backgroundColor: "#f0f0f0", borderWidth: 1, borderColor: "#ddd" },
  sizeDisplayText: { fontSize: 12, fontWeight: "600", color: "#333" },
  actionButtons: { flexDirection: "row", padding: 16, gap: 12, backgroundColor: "#fff", borderTopWidth: 1, borderTopColor: "#eee" },
  editButton: { flex: 1, flexDirection: "row", justifyContent: "center", alignItems: "center", borderWidth: 1, borderColor: "#D4A574", borderRadius: 8, paddingVertical: 12, gap: 8 },
  editButtonText: { color: "#D4A574", fontWeight: "600", fontSize: 14 },
  deleteButton: { flex: 1, flexDirection: "row", justifyContent: "center", alignItems: "center", borderWidth: 1, borderColor: "#ff6b6b", borderRadius: 8, paddingVertical: 12, gap: 8 },
  deleteButtonText: { color: "#ff6b6b", fontWeight: "600", fontSize: 14 },
});
