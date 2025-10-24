import { View, Text, TouchableOpacity, StyleSheet, Image, useWindowDimensions } from "react-native";
import { Ionicons } from "@expo/vector-icons";

type Item = {
  id: string | number;
  name: string;
  description?: string;
  category?: string;
  price: string | number;
  sale?: string | number;
  colors?: string[];
  sizes?: string[];
  sold?: number;
  image?: string;
  status?: string;
};

type ItemCardProps = {
  item: Item;
  onPress?: () => void;
};

export default function ItemCard({ item, onPress }: ItemCardProps) {
  const { width } = useWindowDimensions();
  const isTablet = width > 768;

  const originalPrice = Number.parseFloat(item.price.toString());
  const salePercentage = Number.parseFloat(item.sale?.toString() || "0");
  const finalPrice =
    salePercentage > 0 ? originalPrice - originalPrice * (salePercentage / 100) : originalPrice;

  const colors: string[] = item.colors || [];
  const sizes: string[] = item.sizes || [];

  return (
    <TouchableOpacity
      style={[styles.card, isTablet && styles.tabletCard]}
      onPress={onPress}
      activeOpacity={0.7}
    >
      {/* Image */}
      <View style={styles.imageContainer}>
        <Image
          source={{ uri: item.image || "http://192.168.1.10:8000/Login/SellerCodes/" }}
          style={styles.image}
          resizeMode="cover"
        />
      </View>

      {/* Content */}
      <View style={styles.content}>
        <Text style={styles.name} numberOfLines={2}>
          {item.name}
        </Text>

        <Text style={styles.description} numberOfLines={2}>
          {item.description}
        </Text>

        {/* Meta Info */}
        <View style={styles.metaContainer}>
          <View style={styles.metaItem}>
            <Text style={styles.metaLabel}>Category</Text>
            <Text style={styles.metaValue}>{item.category}</Text>
          </View>

          <View style={styles.metaItem}>
            <Text style={styles.metaLabel}>Colors</Text>
            <View style={styles.colorDots}>
              {colors.slice(0, 3).map((color: string, idx: number) => (
                <View key={idx} style={[styles.colorDot, { backgroundColor: color }]} />
              ))}
              {colors.length > 3 && <Text style={styles.colorMore}>+{colors.length - 3}</Text>}
            </View>
          </View>

          <View style={styles.metaItem}>
            <Text style={styles.metaLabel}>Sizes</Text>
            <Text style={styles.metaValue} numberOfLines={1}>
              {sizes.slice(0, 3).join(", ")}
              {sizes.length > 3 ? "..." : ""}
            </Text>
          </View>
        </View>

        {/* Stats and Price */}
        <View style={styles.statsContainer}>
          <View style={styles.stats}>
            <Text style={styles.soldCount}>{item.sold || 0} Sold</Text>
            {salePercentage > 0 && (
              <View style={styles.saleBadge}>
                <Text style={styles.saleBadgeText}>SALE {Math.round(salePercentage)}%</Text>
              </View>
            )}
          </View>

          <View style={styles.priceContainer}>
            {salePercentage > 0 ? (
              <>
                <Text style={styles.salePrice}>₱{Math.round(finalPrice)}</Text>
                <Text style={styles.originalPrice}>₱{Math.round(originalPrice)}</Text>
              </>
            ) : (
              <Text style={styles.price}>₱{Math.round(originalPrice)}</Text>
            )}
          </View>
        </View>

        {/* Action Buttons */}
        <View style={styles.actionButtons}>
          <TouchableOpacity style={styles.editButton}>
            <Ionicons name="pencil" size={18} color="#D4A574" />
          </TouchableOpacity>
          <TouchableOpacity style={styles.statusButton}>
            <Ionicons
              name={item.status === "Active" ? "toggle" : "toggle-outline"}
              size={18}
              color="#666"
            />
          </TouchableOpacity>
        </View>
      </View>
    </TouchableOpacity>
  );
}
const styles = StyleSheet.create({
  card: {
    backgroundColor: "#fff",
    borderRadius: 12,
    overflow: "hidden",
    marginBottom: 12,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 4,
    elevation: 3,
  },
  tabletCard: {
    flex: 1,
  },
  imageContainer: {
    width: "100%",
    height: 180,
    backgroundColor: "#f0f0f0",
  },
  image: {
    width: "100%",
    height: "100%",
  },
  content: {
    padding: 12,
  },
  name: {
    fontSize: 16,
    fontWeight: "600",
    color: "#333",
    marginBottom: 4,
  },
  description: {
    fontSize: 12,
    color: "#666",
    marginBottom: 8,
  },
  metaContainer: {
    marginBottom: 8,
    gap: 8,
  },
  metaItem: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  metaLabel: {
    fontSize: 11,
    color: "#999",
    fontWeight: "500",
  },
  metaValue: {
    fontSize: 11,
    color: "#333",
    fontWeight: "500",
  },
  colorDots: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
  },
  colorDot: {
    width: 16,
    height: 16,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: "#ddd",
  },
  colorMore: {
    fontSize: 10,
    color: "#666",
    marginLeft: 2,
  },
  statsContainer: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "flex-end",
    marginBottom: 8,
  },
  stats: {
    gap: 4,
  },
  soldCount: {
    fontSize: 12,
    color: "#666",
    fontWeight: "500",
  },
  saleBadge: {
    backgroundColor: "#ff6b6b",
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  saleBadgeText: {
    fontSize: 10,
    color: "#fff",
    fontWeight: "600",
  },
  priceContainer: {
    alignItems: "flex-end",
  },
  price: {
    fontSize: 16,
    fontWeight: "700",
    color: "#333",
  },
  salePrice: {
    fontSize: 16,
    fontWeight: "700",
    color: "#ff6b6b",
  },
  originalPrice: {
    fontSize: 12,
    color: "#999",
    textDecorationLine: "line-through",
  },
  actionButtons: {
    flexDirection: "row",
    gap: 8,
  },
  editButton: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 6,
    borderWidth: 1,
    borderColor: "#D4A574",
    alignItems: "center",
  },
  statusButton: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 6,
    borderWidth: 1,
    borderColor: "#ddd",
    alignItems: "center",
  },
})
